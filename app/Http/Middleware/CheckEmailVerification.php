<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces email verification before accessing the user portal.
 *
 * Alias: check.email
 * Unverified users are redirected to a verification notice page.
 */
class CheckEmailVerification
{
    public function handle(Request $request, Closure $next): Response
    {
        // If auth('user')->user()->email_verified_at is null, redirect to verify notice
        // ...
    }
}
