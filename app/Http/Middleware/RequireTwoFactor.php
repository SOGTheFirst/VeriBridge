<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces two-factor authentication challenge for sensitive routes.
 *
 * Alias: require.2fa
 * If the user has 2FA enabled and has not completed the challenge this session,
 * they are redirected to the 2FA challenge page before proceeding.
 */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth('user')->user();
        // Check session flag set by TwoFactorAuthService after successful challenge
        // ...
    }
}
