<?php

namespace App\Http\Middleware;

use App\Models\KycSubmission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckKYC
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!main('kyc_verification')) {
            return $next($request);
        }

        $user = auth('user')->user();

        if (!$user) {
            return $next($request);
        }

        $approved = KycSubmission::where('user_id', $user->id)
            ->where('status', 'APPROVED')
            ->exists();

        if (!$approved) {
            $allowedRoutes = [
                'user.kyc',
                'user.kyc.*',
                'user.profile',
                'user.profile.*',
                'user.dashboard',
                'user.logout',
            ];

            foreach ($allowedRoutes as $pattern) {
                if ($request->routeIs($pattern)) {
                    return $next($request);
                }
            }

            return redirect()->route('user.kyc')
                ->with('warning', 'Please complete KYC verification to access this feature.');
        }

        return $next($request);
    }
}
