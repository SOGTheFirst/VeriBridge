<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces single-device session policy for user accounts.
 *
 * Alias: single.session:user
 *
 * On each authenticated request, validates that the current session token
 * matches the token stored against the user record. If another device has
 * logged in since, the current session is invalidated and the user is
 * redirected to login with an explanatory flash message.
 */
class SingleSession
{
    public function handle(Request $request, Closure $next, string $guard = 'user'): Response
    {
        $user = auth($guard)->user();
        // Compare session token with user's stored session_id column
        // Invalidate and redirect if mismatch detected
        // ...
    }
}
