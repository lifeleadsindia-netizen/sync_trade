<?php

namespace Tests\Feature;

use App\Models\MemberDetail;
use App\Models\UplineMember;
use App\Services\DappAuthService;
use App\Services\WalletSignatureService;
use Elliptic\EC;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use kornrunner\Keccak;
use Tests\TestCase;

class DappAuthFlowTest extends TestCase
{
    private const DAPP_USER_AGENT = 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36 TrustWallet';

    private const GENERAL_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    private const PRIVATE_KEY = '4c0883a69102937d6231471b5dbb6204fe5129617082792ae468d01a3f362318';

    private const OTHER_PRIVATE_KEY = 'ac0974bec39a17e36ba4a6b4d238ff944bacb478cbed5efcae784d7bf4f2ff80';

    /** @var array<int, string> */
    private array $createdMemberIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    protected function tearDown(): void
    {
        if (! empty($this->createdMemberIds)) {
            UplineMember::whereIn('memberid', $this->createdMemberIds)->delete();
            MemberDetail::whereIn('memberid', $this->createdMemberIds)->delete();
        }

        parent::tearDown();
    }

    private function createTestMember(string $wallet): MemberDetail
    {
        $memberId = 'DAPP'.rand(10000, 99999);
        $this->createdMemberIds[] = $memberId;

        $member = MemberDetail::create([
            'memberid' => $memberId,
            'sponsorid' => 'Root',
            'member_wallet' => $wallet,
            'name' => 'DApp Test Member',
            'mobile' => '98'.rand(10000000, 99999999),
            'email' => strtolower($memberId).'@test.com',
            'country' => 'India',
            'password' => bcrypt('password123'),
            'status' => 'Active',
        ]);

        $upline = new UplineMember;
        $upline->memberid = $memberId;
        $upline->upline_1 = 'Root';
        $upline->save();

        return $member;
    }

    private function walletAddress(string $privateKey): string
    {
        $publicKey = (new EC('secp256k1'))->keyFromPrivate($privateKey)->getPublic();

        return '0x'.substr(Keccak::hash(substr(hex2bin($publicKey->encode('hex')), 1), 256), 24);
    }

    private function signMessage(string $message, string $privateKey): string
    {
        $hash = Keccak::hash("\x19Ethereum Signed Message:\n".strlen($message).$message, 256);
        $signature = (new EC('secp256k1'))->keyFromPrivate($privateKey)->sign($hash, ['canonical' => true]);

        return '0x'
            .str_pad($signature->r->toString(16), 64, '0', STR_PAD_LEFT)
            .str_pad($signature->s->toString(16), 64, '0', STR_PAD_LEFT)
            .dechex($signature->recoveryParam + 27);
    }

    private function loginWithSignature(string $address, string $signingKey, string $userAgent, int $isDapp): TestResponse
    {
        $message = $this->withHeaders(['User-Agent' => $userAgent])
            ->postJson(route('walletNonce'), ['address' => $address])
            ->assertOk()
            ->json('message');

        return $this->withHeaders(['User-Agent' => $userAgent])
            ->postJson(route('addressValidate'), [
                'address' => $address,
                'signature' => $this->signMessage($message, $signingKey),
                'is_dapp_browser' => $isDapp,
            ]);
    }

    public function test_signature_recovery_matches_known_personal_sign_vector(): void
    {
        // Published web3.js eth.accounts.sign('Some data', ...) example.
        $signature = '0xb91467e570a6466aa9e9876cbcd013baba02900b8979d43fe208a4a4f339f5fd6007e74cd82e037b800186422fc2da167c747ef045e5d18a5f5d4300f8e1a0291c';

        $this->assertSame(
            '0x2c7536e3605d9c16a7a3d7b1898e529396a65c23',
            WalletSignatureService::recoverAddress('Some data', $signature)
        );
        $this->assertNull(WalletSignatureService::recoverAddress('Some data', '0x'.str_repeat('0', 130)));
    }

    public function test_wallet_login_is_refused_without_a_signature(): void
    {
        $wallet = $this->walletAddress(self::PRIVATE_KEY);
        $this->createTestMember($wallet);

        $this->postJson(route('addressValidate'), ['address' => $wallet])
            ->assertStatus(422)
            ->assertJsonValidationErrors('signature');

        $this->assertFalse(session()->has('MEMBER_ID'));
    }

    public function test_wallet_login_is_refused_when_another_wallet_signed(): void
    {
        $wallet = $this->walletAddress(self::PRIVATE_KEY);
        $this->createTestMember($wallet);

        $this->loginWithSignature($wallet, self::OTHER_PRIVATE_KEY, self::DAPP_USER_AGENT, 1)
            ->assertStatus(422)
            ->assertJson(['code' => -2])
            ->assertCookieMissing(DappAuthService::COOKIE_NAME);

        $this->assertFalse(session()->has('MEMBER_ID'));
    }

    public function test_message_signed_for_one_wallet_cannot_log_in_another(): void
    {
        $victim = $this->walletAddress(self::PRIVATE_KEY);
        $attacker = $this->walletAddress(self::OTHER_PRIVATE_KEY);
        $this->createTestMember($victim);

        $message = $this->postJson(route('walletNonce'), ['address' => $attacker])->json('message');

        $this->postJson(route('addressValidate'), [
            'address' => $victim,
            'signature' => $this->signMessage($message, self::OTHER_PRIVATE_KEY),
        ])->assertStatus(422);

        $this->assertFalse(session()->has('MEMBER_ID'));
    }

    public function test_sign_in_message_works_only_once(): void
    {
        $wallet = $this->walletAddress(self::PRIVATE_KEY);
        $message = $this->postJson(route('walletNonce'), ['address' => $wallet])->json('message');
        $payload = ['address' => $wallet, 'signature' => $this->signMessage($message, self::PRIVATE_KEY)];

        $this->postJson(route('addressValidate'), $payload)->assertOk()->assertJson(['code' => 0]);
        $this->postJson(route('addressValidate'), $payload)->assertStatus(422);
    }

    public function test_sign_in_message_expires(): void
    {
        $wallet = $this->walletAddress(self::PRIVATE_KEY);
        $message = $this->postJson(route('walletNonce'), ['address' => $wallet])->json('message');

        $this->travel(WalletSignatureService::CHALLENGE_MINUTES + 1)->minutes();

        $this->postJson(route('addressValidate'), [
            'address' => $wallet,
            'signature' => $this->signMessage($message, self::PRIVATE_KEY),
        ])->assertStatus(422);
    }

    /**
     * Same layout as SignClient.formatAuthMessage() in the bundled WalletConnect library.
     */
    private function loginMessage(string $address, string $nonce, string $domain = 'localhost'): string
    {
        return implode("\n", [
            $domain.' wants you to sign in with your Ethereum account:',
            $address,
            '',
            'Sign in to prove you own this wallet. It costs no gas and sends no transaction.',
            '',
            'URI: https://'.$domain,
            'Version: 1',
            'Chain ID: 56',
            'Nonce: '.$nonce,
            'Issued At: 2026-12-24T12:00:00.000Z',
            'Resources:',
        ]);
    }

    private function submitLoginMessage(string $address, string $message, string $signingKey): TestResponse
    {
        return $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])->postJson(route('addressValidate'), [
            'address' => $address,
            'message' => $message,
            'signature' => $this->signMessage($message, $signingKey),
        ]);
    }

    private function loginNonce(): string
    {
        return $this->postJson(route('walletLoginNonce'))->assertOk()->json('nonce');
    }

    public function test_combined_connect_and_sign_logs_in_only_once(): void
    {
        url()->forceRootUrl('http://localhost');
        $wallet = $this->walletAddress(self::PRIVATE_KEY);
        $member = $this->createTestMember($wallet);
        $message = $this->loginMessage($wallet, $this->loginNonce());

        $this->submitLoginMessage($wallet, $message, self::PRIVATE_KEY)
            ->assertOk()
            ->assertJson(['code' => 1, 'memberid' => $member->memberid]);
        $this->submitLoginMessage($wallet, $message, self::PRIVATE_KEY)->assertStatus(422);
    }

    public function test_each_wallet_keeps_its_own_login_code(): void
    {
        url()->forceRootUrl('http://localhost');
        $wallet = $this->walletAddress(self::PRIVATE_KEY);
        $member = $this->createTestMember($wallet);

        $trustMessage = $this->loginMessage($wallet, $this->loginNonce());
        $codes = [];
        foreach (WalletSignatureService::LOGIN_WALLETS as $name) {
            $codes[$name] = $this->postJson(route('walletLoginNonce'), ['wallet' => $name])->assertOk()->json('nonce');
        }
        $this->postJson(route('walletLoginNonce'), ['wallet' => 'unknown'])->assertStatus(422);

        foreach ($codes as $name => $code) {
            $message = $this->loginMessage($wallet, $code);
            $payload = [
                'address' => $wallet,
                'message' => $message,
                'signature' => $this->signMessage($message, self::PRIVATE_KEY),
                'wallet' => $name,
            ];
            $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])
                ->postJson(route('addressValidate'), $payload)
                ->assertOk()
                ->assertJson(['code' => 1, 'memberid' => $member->memberid]);
            $this->postJson(route('addressValidate'), $payload)->assertStatus(422);
        }

        $this->submitLoginMessage($wallet, $trustMessage, self::PRIVATE_KEY)->assertOk()->assertJson(['code' => 1]);
    }

    public function test_combined_login_refuses_wrong_site_code_signer_or_late_message(): void
    {
        url()->forceRootUrl('http://localhost');
        $wallet = $this->walletAddress(self::PRIVATE_KEY);
        $other = $this->walletAddress(self::OTHER_PRIVATE_KEY);
        $this->createTestMember($wallet);

        $this->submitLoginMessage($wallet, $this->loginMessage($wallet, $this->loginNonce(), 'evil.example'), self::PRIVATE_KEY)->assertStatus(422);
        $this->loginNonce();
        $this->submitLoginMessage($wallet, $this->loginMessage($wallet, str_repeat('a', 32)), self::PRIVATE_KEY)->assertStatus(422);
        $this->submitLoginMessage($wallet, $this->loginMessage($wallet, $this->loginNonce()), self::OTHER_PRIVATE_KEY)->assertStatus(422);
        $this->submitLoginMessage($wallet, $this->loginMessage($other, $this->loginNonce()), self::OTHER_PRIVATE_KEY)->assertStatus(422);

        $message = $this->loginMessage($wallet, $this->loginNonce());
        $this->travel(WalletSignatureService::CHALLENGE_MINUTES + 1)->minutes();
        $this->submitLoginMessage($wallet, $message, self::PRIVATE_KEY)->assertStatus(422);

        $this->assertFalse(session()->has('MEMBER_ID'));
    }

    public function test_deep_link_sponsor_reaches_registration_for_new_wallet(): void
    {
        $sponsor = $this->createTestMember('0x'.str_repeat('f6', 20));
        $wallet = $this->walletAddress(self::PRIVATE_KEY);

        $this->withHeaders(['User-Agent' => self::DAPP_USER_AGENT])
            ->get('/?autoconnect=1&ref='.$sponsor->memberid)
            ->assertOk();

        $this->loginWithSignature($wallet, self::PRIVATE_KEY, self::DAPP_USER_AGENT, 1)
            ->assertOk()
            ->assertJson(['code' => 0, 'redirect' => url('/member/register/'.$sponsor->memberid)]);
    }

    public function test_unknown_deep_link_sponsor_is_ignored(): void
    {
        $this->get('/?ref=NOSUCHMEMBER')->assertOk();

        $this->assertFalse(session()->has('sponsorid'));
    }

    public function test_registration_ignores_an_unverified_posted_wallet(): void
    {
        $sponsor = $this->createTestMember('0x'.str_repeat('a7', 20));
        $wallet = '0x'.str_repeat('b8', 20);
        $email = 'unverified'.rand(1000, 9999).'@test.com';

        $this->withSession(['email_verified' => true, 'verified_email' => $email])
            ->post(route('userRegister'), [
                'sponsorid' => $sponsor->memberid,
                'name' => 'Unverified Wallet',
                'email' => $email,
                'country' => 'India',
                'phone_code' => '+91',
                'mobile' => '97'.rand(10000000, 99999999),
                'member_wallet' => $wallet,
            ])->assertSessionHas('failedMsg');

        $this->assertDatabaseMissing('member_details', ['member_wallet' => $wallet]);
    }

    public function test_general_browser_keeps_original_landing_and_redirect_behavior(): void
    {
        $wallet = $this->walletAddress(self::PRIVATE_KEY);
        $member = $this->createTestMember($wallet);

        // 1. General browser landing page loads normally without auto-overlay redirect
        $landing = $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('Connect Wallet');

        // 2. General browser visiting /member/register/{id} without a verified wallet gets the wallet list first
        $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])
            ->get('/member/register/'.$member->memberid)
            ->assertOk()
            ->assertViewIs('member.access.connect-wallet');

        // 3. General browser wallet login does NOT issue persistent DApp auto-login cookie
        $login = $this->loginWithSignature($wallet, self::PRIVATE_KEY, self::GENERAL_USER_AGENT, 0);
        $login->assertStatus(200)->assertJson(['code' => 1]);
        $login->assertCookieMissing(DappAuthService::COOKIE_NAME);

        // 4. General browser logged-in member visiting / still sees landing page normally (no forced redirect)
        $homeAfterLogin = $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])
            ->withSession(['MEMBER_ID' => $member->memberid, 'country' => 'India'])
            ->get('/');
        $homeAfterLogin->assertStatus(200);
        $homeAfterLogin->assertSee('Dashboard');
    }

    public function test_referral_link_asks_for_wallet_before_showing_registration_form(): void
    {
        $sponsor = $this->createTestMember('0x'.str_repeat('e5', 20));
        $referralUrl = '/member/register/'.$sponsor->memberid;

        $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])
            ->get($referralUrl)
            ->assertOk()
            ->assertViewIs('member.access.connect-wallet')
            ->assertSeeInOrder(['MetaMask', 'Trust Wallet', 'TokenPocket', 'SafePal'])
            ->assertSee('id="walletSelectorList"', false)
            ->assertDontSee('name="sponsorid"', false)
            ->assertSessionHas('sponsorid', $sponsor->memberid);

        $this->withSession([WalletSignatureService::VERIFIED_WALLET_SESSION_KEY => '0x'.str_repeat('f6', 20)])
            ->get($referralUrl)
            ->assertOk()
            ->assertViewIs('member.access.register')
            ->assertSee('value="'.$sponsor->memberid.'"', false);
    }

    public function test_logged_in_member_opening_referral_link_goes_to_dashboard(): void
    {
        $member = $this->createTestMember('0x'.str_repeat('e6', 20));

        $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])
            ->withSession(['MEMBER_ID' => $member->memberid])
            ->get('/member/register/'.$member->memberid)
            ->assertRedirect('member/dashboard');
    }

    public function test_dapp_browser_landing_has_auto_connect_and_no_select_wallet_ui(): void
    {
        $response = $this->withHeaders(['User-Agent' => self::DAPP_USER_AGENT])->get('/');

        $response->assertStatus(200);
        $response->assertSee('dappAutoOverlay', false);
        $response->assertSee('BNB Smart Chain (BEP-20)');
        $response->assertSee('eth_accounts');
        $response->assertDontSee('Select Wallet');
    }

    public function test_dapp_browser_unregistered_referral_link_opens_registration_form_with_bnb_default(): void
    {
        $sponsorWallet = '0x'.str_repeat('a1', 20);
        $sponsor = $this->createTestMember($sponsorWallet);

        $response = $this->withHeaders(['User-Agent' => self::DAPP_USER_AGENT])
            ->get('/member/register/'.$sponsor->memberid);

        $response->assertStatus(200);
        $response->assertSee('Create Account');
        $response->assertSee('BNB Smart Chain (BEP-20)');
        $response->assertSee('id="networkSelect"', false);
        $response->assertSee('BNB Default');
        $response->assertSee($sponsor->memberid);
        $response->assertDontSee('WalletConnectProvider');
    }

    public function test_dapp_browser_registered_wallet_logs_in_and_never_logs_off(): void
    {
        $walletLower = $this->walletAddress(self::PRIVATE_KEY);
        $walletMixed = '0x'.strtoupper(substr($walletLower, 2, 20)).substr($walletLower, 22);
        $member = $this->createTestMember($walletLower);

        $response = $this->loginWithSignature($walletMixed, self::PRIVATE_KEY, self::DAPP_USER_AGENT, 1);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 1,
                'memberid' => $member->memberid,
            ]);

        $response->assertCookie(DappAuthService::COOKIE_NAME);
        $response->assertCookie(DappAuthService::DAPP_FLAG_COOKIE, '1');
        $this->assertEquals($member->memberid, session('MEMBER_ID'));

        $persistentCookie = null;
        foreach ($response->headers->getCookies() as $c) {
            if ($c->getName() === DappAuthService::COOKIE_NAME) {
                $persistentCookie = $c->getValue();
                break;
            }
        }
        $this->assertNotNull($persistentCookie);

        // In DApp browser, even after PHP session expires, persistent cookie restores login immediately
        $this->flushSession();
        $this->withHeaders(['User-Agent' => self::DAPP_USER_AGENT])
            ->withUnencryptedCookie(DappAuthService::COOKIE_NAME, $persistentCookie)
            ->withUnencryptedCookie(DappAuthService::DAPP_FLAG_COOKIE, '1')
            ->get('/')
            ->assertRedirect(url('member/dashboard?entry=login'));

        $this->flushSession();
        $this->withHeaders(['User-Agent' => self::DAPP_USER_AGENT])
            ->withUnencryptedCookie(DappAuthService::COOKIE_NAME, $persistentCookie)
            ->withUnencryptedCookie(DappAuthService::DAPP_FLAG_COOKIE, '1')
            ->get('/member/register/1')
            ->assertRedirect(url('member/dashboard?entry=login'));

        $this->flushSession();
        $dashResponse = $this->withHeaders(['User-Agent' => self::DAPP_USER_AGENT])
            ->withUnencryptedCookie(DappAuthService::COOKIE_NAME, $persistentCookie)
            ->withUnencryptedCookie(DappAuthService::DAPP_FLAG_COOKIE, '1')
            ->get('/member/dashboard');
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee($member->memberid);
    }

    public function test_dapp_registration_sets_deactive_ib_status_and_persistent_cookie(): void
    {
        Mail::fake();

        $sponsor = $this->createTestMember('0x'.str_repeat('c3', 20));
        $newWallet = '0x'.str_repeat('d4', 20);
        $email = 'dappreg'.rand(1000, 9999).'@test.com';
        $mobile = '99'.rand(10000000, 99999999);

        $response = $this->withHeaders(['User-Agent' => self::DAPP_USER_AGENT])
            ->withSession([
                WalletSignatureService::VERIFIED_WALLET_SESSION_KEY => $newWallet,
                'email_verified' => true,
                'verified_email' => $email,
            ])->post(route('userRegister'), [
                'sponsorid' => $sponsor->memberid,
                'name' => 'New DApp User',
                'email' => $email,
                'country' => 'India',
                'phone_code' => '+91',
                'mobile' => $mobile,
                'is_dapp_browser' => 1,
            ]);

        $registered = MemberDetail::whereRaw('LOWER(member_wallet) = ?', [strtolower($newWallet)])->first();
        $this->assertNotNull($registered);
        $this->createdMemberIds[] = $registered->memberid;

        $this->assertEquals('Deactive', $registered->ib_status);
        $response->assertRedirect('member/dashboard?entry=login');
        $response->assertCookie(DappAuthService::COOKIE_NAME);
        $this->assertEquals($registered->memberid, session('MEMBER_ID'));
    }
}
