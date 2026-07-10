<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces KYC submission before high-value actions.
 *
 * Alias: check.kyc
 * Checks KycSubmission status for the authenticated user.
 * PENDING or absent → redirect to the KYC submission flow.
 * APPROVED → continue.
 */
class CheckKYC
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth('user')->user();
        // Check user's latest KycSubmission status; redirect if not APPROVED
        // ...
    }
}
