<?php

namespace App\Http\Controllers\User;

use App\Models\ClientSubscription;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SubscriptionPlan;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Stripe\StripeClient;

class SubscriptionController extends Controller
{
    private function stripe(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }

    public function index()
    {
        $user          = auth('user')->user();
        $pt            = 'My Subscriptions';
        $subscriptions = $user->subscriptions()->with(['service', 'plan'])->latest()->get();

        return view(temp('user.subscriptions.index'), compact('pt', 'subscriptions'));
    }

    /**
     * Full pricing page — the designated plan purchase page
     */
    public function pricing()
    {
        $user = auth('user')->user();
        $pt   = 'Choose Your Plan';

        $businessCategoryId  = ServiceCategory::where('slug', 'monthly-business-plans')->value('id');
        $oneOffCategoryId    = ServiceCategory::where('slug', 'one-time-verification')->value('id');
        $eldercareCategoryId = ServiceCategory::where('slug', 'eldercare-oversight')->value('id');

        // Business monthly plans
        $businessPlans = SubscriptionPlan::where('is_active', true)
            ->whereHas('service', fn($q) => $q->where('category_id', $businessCategoryId))
            ->with('service')
            ->orderBy('price_gbp')
            ->get();

        // ElderCare monthly plans (Platinum has price_gbp = 0 → contact card)
        $eldercarePlans = SubscriptionPlan::where('is_active', true)
            ->whereHas('service', fn($q) => $q->where('category_id', $eldercareCategoryId)->where('service_type', 'SUBSCRIPTION'))
            ->with('service')
            ->orderBy('price_gbp')
            ->get();

        // Business one-off services
        $businessOneOffs = Service::where('service_type', 'ONE_OFF')
            ->where('is_active', true)
            ->where('category_id', $oneOffCategoryId)
            ->orderBy('base_price')
            ->get();

        // ElderCare one-off services
        $eldercareOneOffs = Service::where('service_type', 'ONE_OFF')
            ->where('is_active', true)
            ->where('category_id', $eldercareCategoryId)
            ->orderBy('base_price')
            ->get();

        $activeSub = $user->activeSubscription();

        // Legacy aliases so any other code referencing $plans / $oneOffServices still works
        $plans          = $businessPlans;
        $oneOffServices = $businessOneOffs;

        return view(temp('user.subscriptions.pricing'), compact(
            'pt', 'activeSub',
            'plans', 'oneOffServices',
            'businessPlans', 'businessOneOffs',
            'eldercarePlans', 'eldercareOneOffs'
        ));
    }

    /**
     * Initiate Stripe Checkout Session for a subscription plan
     */
    public function checkout(Request $request)
    {
        $request->validate([
            'plan_id'             => ['required', 'exists:subscription_plans,id'],
            'project_description' => ['nullable', 'string', 'max:500'],
            'location'            => ['nullable', 'string', 'max:255'],
        ]);

        $user = auth('user')->user();
        $plan = SubscriptionPlan::with('service')->findOrFail($request->plan_id);
        $uuid = $request->route('uuid');

        // Platinum / custom-priced plans have price_gbp = 0 — cannot go to Stripe
        if ((float) $plan->price_gbp <= 0) {
            return redirect()->route('contact')
                ->with('info', 'Please contact us to arrange your ' . $plan->name . ' package.');
        }

        // Create a PENDING record so the webhook can locate it by stripe_session_id
        $sub = ClientSubscription::create([
            'user_id'             => $user->id,
            'service_id'          => $plan->service_id,
            'plan_id'             => $plan->id,
            'status'              => 'PENDING',
            'amount_gbp'          => $plan->price_gbp,
            'project_description' => $request->project_description,
            'location'            => $request->location,
        ]);

        $successUrl = route('user.subscriptions.success', ['uuid' => $uuid]) . '?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl  = route('user.subscriptions.checkout-cancelled', ['uuid' => $uuid]);

        try {
            $session = $this->stripe()->checkout->sessions->create([
                'mode'           => 'subscription',
                'currency'       => 'gbp',
                'customer_email' => $user->email,
                'line_items'     => [[
                    'price_data' => [
                        'currency'     => 'gbp',
                        'unit_amount'  => (int) round($plan->price_gbp * 100),
                        'product_data' => [
                            'name'        => $plan->name,
                            'description' => $plan->description,
                        ],
                        'recurring'    => ['interval' => 'month'],
                    ],
                    'quantity'   => 1,
                ]],
                'success_url'    => $successUrl,
                'cancel_url'     => $cancelUrl,
                'metadata'       => [
                    'subscription_id' => $sub->id,
                    'user_id'         => $user->id,
                    'plan_id'         => $plan->id,
                ],
            ]);

            $sub->update(['stripe_session_id' => $session->id]);

            return redirect($session->url);

        } catch (\Exception $e) {
            $sub->delete();
            return back()->withErrors(['stripe' => 'Could not initiate payment: ' . $e->getMessage()]);
        }
    }

    /**
     * Stripe redirects here after successful payment.
     * Acts as a reliable fallback when the webhook hasn't fired yet (e.g. localhost).
     */
    public function success(Request $request)
    {
        $user      = auth('user')->user();
        $pt        = 'Payment Successful';
        $sessionId = $request->get('session_id');
        $sub       = null;

        if ($sessionId) {
            $sub = $user->subscriptions()
                ->where('stripe_session_id', $sessionId)
                ->with('plan')
                ->first();

            // Fallback: look up via Stripe API using session metadata
            if (!$sub) {
                try {
                    $stripeSession = $this->stripe()->checkout->sessions->retrieve($sessionId);
                    if ($stripeSession->status === 'complete') {
                        $subId = $stripeSession->metadata->subscription_id ?? null;
                        if ($subId) {
                            $sub = $user->subscriptions()->with('plan')->find($subId);
                            if ($sub) {
                                $sub->update(['stripe_session_id' => $sessionId]);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning("SubscriptionController::success — could not retrieve Stripe session {$sessionId}: " . $e->getMessage());
                }
            }
        }

        if ($sub && $sub->status === 'PENDING') {
            $sub->update([
                'status'     => 'ACTIVE',
                'started_at' => now(),
                'renewal_at' => now()->addMonth(),
            ]);
            $sub->refresh();

            // Activate the user's draft project
            $project = $user->projects()->where('status', 'DRAFT')->latest()->first();
            if ($project) {
                $project->update(['status' => 'ACTIVE']);
            }
            if (!$user->active_project_id && $project) {
                $user->update(['active_project_id' => $project->id]);
            }

            // Create payment record if the webhook hasn't done it yet
            if (!Payment::where('transaction_ref', $sessionId)->exists()) {
                Payment::create([
                    'user_id'           => $sub->user_id,
                    'subscription_id'   => $sub->id,
                    'amount_gbp'        => $sub->amount_gbp,
                    'payment_method'    => 'STRIPE',
                    'status'            => 'COMPLETED',
                    'transaction_ref'   => $sessionId,
                    'gateway_reference' => $sessionId,
                    'paid_at'           => now(),
                ]);
            }

            // Create invoice if the webhook hasn't done it yet
            if (!Invoice::where('subscription_id', $sub->id)->where('status', 'PAID')->exists()) {
                Invoice::create([
                    'user_id'         => $sub->user_id,
                    'subscription_id' => $sub->id,
                    'invoice_number'  => 'INV-' . strtoupper(substr(uniqid(), -8)),
                    'amount_gbp'      => $sub->amount_gbp,
                    'status'          => 'PAID',
                    'issued_at'       => now(),
                    'due_at'          => now(),
                    'paid_at'         => now(),
                ]);
            }

            app(EmailTemplateService::class)->send($user->email, 'subscription-activated', [
                'user_name' => $user->fullname,
                'site_name' => config('app.name'),
                'plan_name' => $sub->plan->name ?? 'Your Plan',
                'amount'    => '£' . number_format((float) $sub->amount_gbp, 2),
                'date'      => now()->format('d M Y'),
            ]);
        }

        if (!$sub) {
            $sub = $user->activeSubscription();
        }

        return view(temp('user.subscriptions.success'), compact('pt', 'sub'));
    }

    /**
     * Stripe redirects here when user backs out of Checkout
     */
    public function checkoutCancelled()
    {
        return redirect()
            ->route('user.subscriptions.pricing', ['uuid' => request()->route('uuid')])
            ->with('info', 'Payment was not completed. You can try again whenever you are ready.');
    }

    // ─── Legacy / manual (admin-assigned subscriptions) ─────────────────────

    public function create()
    {
        $pt    = 'Choose a Plan';
        $plans = SubscriptionPlan::where('is_active', true)->with('service')->orderBy('price_gbp')->get();
        return view(temp('user.subscriptions.create'), compact('pt', 'plans'));
    }

    public function cancel($subscription)
    {
        $sub = auth('user')->user()->subscriptions()->findOrFail($subscription);
        $sub->cancel();

        return back()->with('success', 'Subscription cancelled.');
    }
}