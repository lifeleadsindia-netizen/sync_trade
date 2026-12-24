<?php

namespace Tests\Feature;

use App\Models\MemberDetail;
use App\Models\UplineMember;
use App\Services\DappAuthService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DappAuthFlowTest extends TestCase
{
    private const DAPP_USER_AGENT = 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36 TrustWallet';

    private const GENERAL_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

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

    public function test_general_browser_keeps_original_landing_and_redirect_behavior(): void
    {
        $wallet = '0x'.str_repeat('e5', 20);
        $member = $this->createTestMember($wallet);

        // 1. General browser landing page loads normally without auto-overlay redirect
        $landing = $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('Connect Wallet');

        // 2. General browser visiting /member/register/{id} without address in session redirects to /
        $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])
            ->get('/member/register/'.$member->memberid)
            ->assertRedirect('/');

        // 3. General browser wallet login does NOT issue persistent DApp auto-login cookie
        $login = $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])
            ->postJson(route('addressValidate'), [
                'address' => $wallet,
                'is_dapp_browser' => 0,
            ]);
        $login->assertStatus(200)->assertJson(['code' => 1]);
        $login->assertCookieMissing(DappAuthService::COOKIE_NAME);

        // 4. General browser logged-in member visiting / still sees landing page normally (no forced redirect)
        $homeAfterLogin = $this->withHeaders(['User-Agent' => self::GENERAL_USER_AGENT])
            ->withSession(['MEMBER_ID' => $member->memberid, 'country' => 'India'])
            ->get('/');
        $homeAfterLogin->assertStatus(200);
        $homeAfterLogin->assertSee('Dashboard');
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
        $walletLower = '0x'.str_repeat('b2', 20);
        $walletMixed = '0x'.str_repeat('B2', 10).str_repeat('b2', 10);
        $member = $this->createTestMember($walletLower);

        $response = $this->withHeaders(['User-Agent' => self::DAPP_USER_AGENT])
            ->postJson(route('addressValidate'), [
                'address' => $walletMixed,
                'is_dapp_browser' => 1,
            ]);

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
                'address' => $newWallet,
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
