<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates user portal routes by subscription plan permission keys.
 *
 * Usage: ->middleware('check.plan:site-visits')
 *
 * Permission keys are stored in SubscriptionPlan.features['permissions'] (JSON array).
 * Calls User::planHasFeature($key) which reads the active ClientSubscription's plan.
 *
 * Unauthenticated → redirect to login
 * No active plan or missing permission → redirect to pricing with flash message
 */
class CheckPlanPermission
{
    public function handle(Request $request, Closure $next, string ...$features): Response
    {
        $user = auth('user')->user();
        // Redirect to user.subscriptions.pricing if user lacks any of $features
        // ...
    }
}
