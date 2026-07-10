<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPlanPermission
{
    /**
     * Gate user portal routes behind plan features.
     *
     * Usage on a route: ->middleware('check.plan:bridge-ai')
     * Pass comma-separated features to require any one of them:
     *   ->middleware('check.plan:analytics,bridge-ai')
     */
    public function handle(Request $request, Closure $next, string ...$features): Response
    {
        $user = auth('user')->user();

        if (!$user) {
            return redirect()->route('user.login');
        }

        // If no feature gates are specified, just ensure any active subscription exists.
        if (empty($features)) {
            return $next($request);
        }

        $subscription = $user->subscriptions()
            ->where('status', 'ACTIVE')
            ->where(function ($q) {
                $q->whereNull('ends_at')
                  ->orWhere('ends_at', '>', now());
            })
            ->latest()
            ->with('plan')
            ->first();

        if (!$subscription || !$subscription->plan) {
            return $this->denyAccess($request, 'You need an active subscription to access this area.');
        }

        $featuresData  = $subscription->plan->features ?? [];
        // Support both structured format {"permissions":[...]} and legacy flat array
        $planFeatures = is_array($featuresData['permissions'] ?? null)
            ? $featuresData['permissions']
            : (array) $featuresData;

        foreach ($features as $feature) {
            if (in_array($feature, $planFeatures)) {
                return $next($request);
            }
        }

        $planName = $subscription->plan->name;
        return $this->denyAccess(
            $request,
            "Your {$planName} plan does not include access to this feature. Upgrade to unlock it."
        );
    }

    private function denyAccess(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['error' => $message], 403);
        }

        // Build redirect URL — keep the uuid segment if present.
        $uuid = $request->route('uuid');
        $redirectRoute = $uuid
            ? route('user.subscriptions', ['uuid' => $uuid])
            : route('user.subscriptions', ['uuid' => '']);

        return redirect($redirectRoute)->with('plan_error', $message);
    }
}
