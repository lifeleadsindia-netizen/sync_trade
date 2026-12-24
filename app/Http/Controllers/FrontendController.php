<?php

namespace App\Http\Controllers;

use App\Models\MemberDetail;
use App\Services\DappAuthService;
use Illuminate\Http\Request;

class FrontendController extends Controller
{
    public function index(Request $request)
    {
        $this->rememberSponsor($request);

        if (! $request->boolean('logged_out') && DappAuthService::isDappBrowserRequest($request)) {
            $member = DappAuthService::restoreFromCookie($request, true);
            if ($member) {
                return redirect('member/dashboard?entry=login');
            }
        }

        return view('frontend.index', [
            'sponsorId' => session('sponsorid', '1'),
            'loggedOut' => $request->boolean('logged_out'),
        ]);
    }

    /**
     * Keep the sponsor carried by the wallet deep link, because the wallet browser has its own session.
     */
    private function rememberSponsor(Request $request): void
    {
        $sponsorId = $request->query('ref');
        if (! is_string($sponsorId) || $sponsorId === '') {
            return;
        }

        $sponsor = MemberDetail::where('memberid', strtoupper(trim($sponsorId)))->first();
        if ($sponsor) {
            $request->session()->put('sponsorid', $sponsor->memberid);
        }
    }
}
