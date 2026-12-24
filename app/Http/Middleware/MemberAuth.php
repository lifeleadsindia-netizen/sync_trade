<?php

namespace App\Http\Middleware;

use App\Services\DappAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MemberAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('MEMBER_ID')) {
            $restored = DappAuthService::restoreFromCookie($request, false);
            if (! $restored) {
                session()->flash('accessMsg', 'Assess Denied. Please login using your email and password');

                return redirect('/member');
            }
        } elseif (DappAuthService::isDappBrowserRequest($request)) {
            DappAuthService::restoreFromCookie($request, false);
        }

        return $next($request);
    }
}
