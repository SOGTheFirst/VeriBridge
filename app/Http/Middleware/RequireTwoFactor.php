<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactor
{
    public function handle(Request $request, Closure $next, string $guard = 'user'): Response
    {
        if (!main('two_factor_auth')) {
            return $next($request);
        }

        $challengeRoutes = [
            'user.2fa.challenge',
            'user.2fa.challenge.verify',
            'user.2fa.challenge.recovery',
        ];

        // Mid-challenge: user is not yet logged in but has a pending 2FA token
        if (session()->has('2fa_pending_token')) {
            if (in_array($request->route()->getName(), $challengeRoutes)) {
                return $next($request);
            }
            return redirect()->route('user.2fa.challenge');
        }

        // Fully authenticated but hasn't passed 2FA this session
        $user = Auth::guard($guard)->user();
        if ($user && $user->hasTwoFactorEnabled() && !session()->get('2fa_verified')) {
            if (in_array($request->route()->getName(), $challengeRoutes)) {
                return $next($request);
            }
            return redirect()->route('user.2fa.challenge');
        }

        return $next($request);
    }
}
