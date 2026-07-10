<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\SecurityService;

class CheckEmailVerification
{
    protected $securityService;

    public function __construct(SecurityService $securityService)
    {
        $this->securityService = $securityService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = auth('user')->user();

        if ($this->securityService->isEmailVerificationRequired() && $user && !$user->email_verified_at) {
            $allowedRoutes = [
                'user.verification.*',
                'user.logout',
                'user.resend.verification',
            ];

            foreach ($allowedRoutes as $route) {
                if ($request->routeIs($route)) {
                    return $next($request);
                }
            }

            return redirect()->route('user.verification.notice')
                ->with('warning', 'Please verify your email address to continue.');
        }

        return $next($request);
    }
}
