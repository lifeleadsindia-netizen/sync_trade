<?php

namespace App\Services;

use App\Models\MemberDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class DappAuthService
{
    public const COOKIE_NAME = 'sync_trade_dapp_auth';

    public const DAPP_FLAG_COOKIE = 'sync_trade_is_dapp';

    /**
     * Persistent auto-login duration (365 days in minutes).
     */
    public const COOKIE_MINUTES = 525600;

    /**
     * Determine whether the incoming HTTP request originates from a Wallet DApp Browser.
     */
    public static function isDappBrowserRequest(Request $request): bool
    {
        if ($request->boolean('is_dapp_browser') || $request->cookie(self::DAPP_FLAG_COOKIE) === '1') {
            return true;
        }

        $ua = (string) $request->userAgent();
        if ($ua === '') {
            return false;
        }

        return (bool) preg_match('/\b(TrustWallet|MetaMaskMobile|SafePal|TokenPocket|BitKeep|BitgetWallet|OKApp|imToken|CoinbaseWallet|MathWallet)\b|Trust\//i', $ua);
    }

    /**
     * Find a member matching the given wallet address (case-insensitive).
     */
    public static function findMemberByWallet(?string $wallet): ?MemberDetail
    {
        $clean = trim((string) $wallet);
        if ($clean === '') {
            return null;
        }

        return MemberDetail::whereRaw('LOWER(TRIM(member_wallet)) = ?', [strtolower($clean)])->first();
    }

    /**
     * Establish the authenticated member session and optionally queue the persistent auto-login cookie.
     */
    public static function establishSession(
        Request $request,
        MemberDetail $member,
        bool $issuePersistentCookie = false,
        bool $showDashboardPopup = true
    ): void {
        $request->session()->put('MEMBER_ID', $member->memberid);
        $request->session()->put('address', $member->member_wallet);
        $request->session()->put('country', $member->country);
        $request->session()->put('userid', $member->memberid);
        $request->session()->put('name', $member->name);
        $request->session()->put('email', $member->email);
        $request->session()->put('mobile', $member->mobile);

        if ($showDashboardPopup) {
            $request->session()->put('show_dashboard_popup', true);
            $request->session()->flash('show_dashboard_popup', true);
        }

        if ($issuePersistentCookie && ! empty($member->member_wallet)) {
            self::queueRememberCookie($member);
        }
    }

    /**
     * Queue a 365-day signed auto-login cookie for DApp Browser sessions.
     */
    public static function queueRememberCookie(MemberDetail $member): void
    {
        $wallet = strtolower(trim((string) $member->member_wallet));
        if ($wallet === '') {
            return;
        }

        $payload = json_encode([
            'memberid' => (string) $member->memberid,
            'wallet' => $wallet,
            'sig' => self::makeSignature($member, $wallet),
        ]);

        if ($payload === false) {
            return;
        }

        $sameSite = config('session.same_site', 'lax');
        $secure = config('session.secure');

        Cookie::queue(Cookie::make(
            self::COOKIE_NAME,
            $payload,
            self::COOKIE_MINUTES,
            '/',
            null,
            $secure,
            true,
            false,
            $sameSite
        ));

        Cookie::queue(Cookie::make(
            self::DAPP_FLAG_COOKIE,
            '1',
            self::COOKIE_MINUTES,
            '/',
            null,
            $secure,
            false,
            false,
            $sameSite
        ));
    }

    /**
     * Restore a member session from the persistent auto-login cookie (DApp Browser only).
     */
    public static function restoreFromCookie(Request $request, bool $showDashboardPopup = false): ?MemberDetail
    {
        if (! self::isDappBrowserRequest($request)) {
            return null;
        }

        if ($request->session()->has('MEMBER_ID')) {
            $existing = MemberDetail::where('memberid', $request->session()->get('MEMBER_ID'))->first();
            if ($existing && $existing->status !== 'Blocked') {
                if (! $request->hasCookie(self::COOKIE_NAME) && ! empty($existing->member_wallet)) {
                    self::queueRememberCookie($existing);
                }

                return $existing;
            }
        }

        $rawCookie = $request->cookie(self::COOKIE_NAME);
        if (! is_string($rawCookie) || $rawCookie === '') {
            return null;
        }

        $decoded = json_decode($rawCookie, true);
        if (! is_array($decoded) || empty($decoded['memberid']) || empty($decoded['wallet']) || empty($decoded['sig'])) {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return null;
        }

        $member = MemberDetail::where('memberid', $decoded['memberid'])->first();
        if (! $member || $member->status === 'Blocked' || empty($member->member_wallet)) {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return null;
        }

        $memberWallet = strtolower(trim((string) $member->member_wallet));
        $cookieWallet = strtolower(trim((string) $decoded['wallet']));
        $expectedSig = self::makeSignature($member, $memberWallet);

        if (! hash_equals($memberWallet, $cookieWallet) || ! hash_equals($expectedSig, (string) $decoded['sig'])) {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return null;
        }

        self::establishSession($request, $member, false, $showDashboardPopup);

        return $member;
    }

    /**
     * Clear the member session and expire the persistent auto-login cookie.
     */
    public static function clearAuth(Request $request): void
    {
        $request->session()->forget([
            'address',
            WalletSignatureService::VERIFIED_WALLET_SESSION_KEY,
            'MEMBER_ID',
            'country',
            'userid',
            'name',
            'email',
            'mobile',
            'show_dashboard_popup',
        ]);

        Cookie::queue(Cookie::forget(self::COOKIE_NAME));
    }

    /**
     * The "v2" prefix invalidates cookies issued before wallet signatures were required.
     */
    private static function makeSignature(MemberDetail $member, string $normalizedWallet): string
    {
        $data = 'v2|'.$member->id.'|'.$member->memberid.'|'.$normalizedWallet;

        return hash_hmac('sha256', $data, (string) config('app.key'));
    }
}
