<?php

namespace App\Http\Controllers;

use App\Services\DappAuthService;
use Illuminate\Http\Request;

class FrontendController extends Controller
{
    public function index(Request $request)
    {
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
}
