<?php

namespace App\Http\Controllers\Control;

use App\Http\Controllers\Controller;
use App\Models\ClientSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Admin control over client subscription lifecycle.
 *
 * Routes: control.subscriptions.*
 * Allows admin to assign plans, extend billing cycles, cancel, and reactivate
 * without going through the Stripe checkout flow (manual overrides).
 */
class SubscriptionManagementController extends Controller
{
    public function index()
    {
        // Paginated list of all subscriptions with plan and client info
        // ...
    }

    public function userHistory(User $user)
    {
        // Full subscription history for a single client
        // ...
    }

    public function assign(Request $request, User $user)
    {
        $request->validate([
            'plan_id'    => 'required|exists:subscription_plans,id',
            'started_at' => 'required|date',
            'renewal_at' => 'nullable|date|after:started_at',
        ]);
        // Deactivate any current plan, create new ClientSubscription as ACTIVE
        // ...
    }

    public function extend(Request $request, ClientSubscription $subscription)
    {
        $request->validate([
            'renewal_at' => 'required|date|after:today',
        ]);
        // Extend the renewal_at date for the subscription
        // ...
    }

    public function cancel(ClientSubscription $subscription)
    {
        // Mark subscription CANCELLED; optionally cancel Stripe subscription
        // ...
    }

    public function reactivate(ClientSubscription $subscription)
    {
        // Reactivate a previously cancelled subscription
        // ...
    }
}
