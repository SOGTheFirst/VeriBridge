<?php

namespace App\Http\Controllers\Control;

use App\Http\Controllers\Controller;
use App\Models\ClientSubscription;
use App\Models\Service;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SubscriptionManagementController extends Controller
{
    public function index(): View
    {
        $subscriptions = Schema::hasTable('subscriptions')
            ? ClientSubscription::with(['client', 'plan', 'service'])
                ->latest()
                ->paginate(30)
            : collect();

        $stats = [
            'total'     => ClientSubscription::count(),
            'active'    => ClientSubscription::where('status', 'ACTIVE')->count(),
            'cancelled' => ClientSubscription::where('status', 'CANCELLED')->count(),
            'expired'   => ClientSubscription::where('status', 'EXPIRED')->count(),
        ];

        return view('control.subscriptions.index', compact('subscriptions', 'stats'));
    }

    public function plans(): View
    {
        $plans = Schema::hasTable('subscription_plans')
            ? SubscriptionPlan::with('service')->orderBy('price_gbp')->get()
            : collect();

        $services = Service::where('is_active', true)->get();

        return view('control.subscriptions.plans', compact('plans', 'services'));
    }

    public function userSubscriptions(User $user): View
    {
        $subscriptions = $user->subscriptions()
            ->with(['plan', 'service'])
            ->latest()
            ->get();

        $activeSub  = $subscriptions->where('status', 'ACTIVE')->first();
        $allPlans   = SubscriptionPlan::where('is_active', true)->with('service')->orderBy('price_gbp')->get();

        return view('control.subscriptions.user', compact('user', 'subscriptions', 'activeSub', 'allPlans'));
    }

    public function assignForm(User $user): View
    {
        $plans    = SubscriptionPlan::where('is_active', true)->with('service')->orderBy('price_gbp')->get();
        $services = Service::where('is_active', true)->get();

        return view('control.subscriptions.assign', compact('user', 'plans', 'services'));
    }

    public function assignPlan(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'plan_id'    => ['required', 'exists:subscription_plans,id'],
            'started_at' => ['nullable', 'date'],
            'ends_at'    => ['nullable', 'date', 'after:started_at'],
            'notes'      => ['nullable', 'string', 'max:500'],
        ]);

        $plan = SubscriptionPlan::with('service')->findOrFail($request->plan_id);

        // Cancel any existing active subscription
        $user->subscriptions()
            ->where('status', 'ACTIVE')
            ->update(['status' => 'CANCELLED', 'ends_at' => now()]);

        ClientSubscription::create([
            'user_id'    => $user->id,
            'service_id' => $plan->service_id,
            'plan_id'    => $plan->id,
            'status'     => 'ACTIVE',
            'started_at' => $request->started_at ?? now(),
            'ends_at'    => $request->ends_at ?? null,
            'renewal_at' => now()->addMonth(),
            'amount_gbp' => $plan->price_gbp,
        ]);

        return redirect()
            ->route('control.subscriptions.user', $user)
            ->with('success', "{$plan->name} assigned to {$user->firstname} {$user->lastname} successfully.");
    }

    public function cancel(Request $request, ClientSubscription $subscription): RedirectResponse
    {
        $subscription->update([
            'status'  => 'CANCELLED',
            'ends_at' => now(),
        ]);

        return back()->with('success', 'Subscription cancelled.');
    }

    public function reactivate(Request $request, ClientSubscription $subscription): RedirectResponse
    {
        // Cancel any other active subscription for this user first
        ClientSubscription::where('user_id', $subscription->user_id)
            ->where('status', 'ACTIVE')
            ->where('id', '!=', $subscription->id)
            ->update(['status' => 'CANCELLED', 'ends_at' => now()]);

        $subscription->update([
            'status'     => 'ACTIVE',
            'ends_at'    => null,
            'renewal_at' => now()->addMonth(),
        ]);

        return back()->with('success', 'Subscription reactivated.');
    }

    public function extend(Request $request, ClientSubscription $subscription): RedirectResponse
    {
        $request->validate([
            'extend_months' => ['required', 'integer', 'min:1', 'max:24'],
        ]);

        $months  = (int) $request->extend_months;
        $base    = $subscription->ends_at && $subscription->ends_at->isFuture()
                    ? $subscription->ends_at
                    : now();

        $newEndsAt    = $base->copy()->addMonths($months);
        $newRenewalAt = $base->copy()->addMonths($months);

        $subscription->update([
            'ends_at'    => $newEndsAt,
            'renewal_at' => $newRenewalAt,
            'status'     => 'ACTIVE',
        ]);

        return back()->with('success', "Subscription extended by {$months} month(s).");
    }
}
