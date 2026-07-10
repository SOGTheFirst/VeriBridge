<?php

namespace App\Http\Controllers\Ipn;

use App\Http\Controllers\Controller;
use App\Models\ClientSubscription;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\VerificationOrder;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Event;
use Stripe\StripeClient;

class StripeWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        // Signature already verified by VerifyStripeWebhook middleware
        try {
            $event = Event::constructFrom(json_decode($request->getContent(), true));
        } catch (\Exception $e) {
            Log::error('Stripe webhook JSON parse error: ' . $e->getMessage());
            return response('Invalid payload', 400);
        }

        Log::info("Stripe webhook received: {$event->type}", ['event_id' => $event->id]);

        match ($event->type) {
            'checkout.session.completed'          => $this->handleCheckoutCompleted($event),
            'invoice.payment_succeeded'           => $this->handleInvoicePaid($event),
            'invoice.payment_failed'              => $this->handleInvoiceFailed($event),
            'customer.subscription.deleted'       => $this->handleSubscriptionCancelled($event),
            'customer.subscription.updated'       => $this->handleSubscriptionUpdated($event),
            default                               => null,
        };

        return response('OK', 200);
    }

    private function handleCheckoutCompleted(Event $event): void
    {
        $session  = $event->data->object;
        $metadata = (array) ($session->metadata ?? []);

        // Route to the correct handler based on what was purchased
        if (($metadata['type'] ?? '') === 'order') {
            $this->handleOrderCheckoutCompleted($session, $metadata);
            return;
        }

        $this->handleSubscriptionCheckoutCompleted($session);
    }

    private function handleOrderCheckoutCompleted(object $session, array $metadata): void
    {
        $order = VerificationOrder::where('stripe_session_id', $session->id)->first();

        if (!$order) {
            Log::warning("Stripe order webhook: no matching order for session {$session->id}");
            return;
        }

        // Atomic guard — if already PAID (processed by success redirect), skip
        $affected = VerificationOrder::where('id', $order->id)
            ->where('payment_status', 'UNPAID')
            ->update([
                'payment_status' => 'PAID',
                'status'         => 'IN_PROGRESS',
            ]);

        if ($affected === 0) {
            return; // Already handled
        }

        $order->refresh();

        if (!Payment::where('transaction_ref', $session->id)->exists()) {
            Payment::create([
                'user_id'           => $order->user_id,
                'order_id'          => $order->id,
                'amount_gbp'        => $order->cost_gbp,
                'payment_method'    => 'STRIPE',
                'status'            => 'COMPLETED',
                'transaction_ref'   => $session->id,
                'gateway_reference' => $session->payment_intent,
                'paid_at'           => now(),
            ]);
        }

        // Activate project if it's still in DRAFT and send confirmation email
        $user = User::find($order->user_id);
        if ($user) {
            $project = $user->projects()->where('status', 'DRAFT')->latest()->first();
            if ($project) {
                $project->update(['status' => 'ACTIVE']);
                if (!$user->active_project_id) {
                    $user->update(['active_project_id' => $project->id]);
                }
            }

            app(EmailTemplateService::class)->send($user->email, 'order-paid', [
                'user_name'    => $user->fullname,
                'site_name'    => config('app.name'),
                'order_ref'    => '#' . $order->id,
                'service_name' => $order->service->name ?? 'Service',
                'amount'       => '£' . number_format((float) $order->cost_gbp, 2),
                'date'         => now()->format('d M Y'),
            ]);
        }

        Log::info("Order {$order->id} paid and activated via Stripe session {$session->id}");
    }

    private function handleSubscriptionCheckoutCompleted(object $session): void
    {
        // Retrieve the pending subscription we stored before redirecting to Stripe
        $sub = ClientSubscription::where('stripe_session_id', $session->id)->first();

        if (!$sub) {
            Log::warning("Stripe checkout.session.completed: no matching subscription for session {$session->id}");
            return;
        }

        // Store Stripe customer + subscription IDs for future renewal webhooks
        $sub->update([
            'status'                    => 'ACTIVE',
            'started_at'                => now(),
            'renewal_at'                => now()->addMonth(),
            'stripe_customer_id'        => $session->customer,
            'stripe_subscription_id'    => $session->subscription,
        ]);

        // Record the payment (guard against duplicate if success-redirect already created it)
        if (!Payment::where('transaction_ref', $session->id)->exists()) {
            Payment::create([
                'user_id'           => $sub->user_id,
                'subscription_id'   => $sub->id,
                'amount_gbp'        => $sub->amount_gbp,
                'payment_method'    => 'STRIPE',
                'status'            => 'COMPLETED',
                'transaction_ref'   => $session->id,
                'gateway_reference' => $session->payment_intent ?? $session->subscription,
                'paid_at'           => now(),
            ]);
        }

        // Issue an invoice (guard against duplicate)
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

        // Activate the user's pending project and send confirmation email
        $user = User::find($sub->user_id);
        if ($user) {
            $project = $user->projects()
                ->where('status', 'DRAFT')
                ->latest()
                ->first();

            if ($project) {
                $project->update(['status' => 'ACTIVE']);
                if (!$user->active_project_id) {
                    $user->update(['active_project_id' => $project->id]);
                }
            }

            $sub->load('plan');
            app(EmailTemplateService::class)->send($user->email, 'subscription-activated', [
                'user_name' => $user->fullname,
                'site_name' => config('app.name'),
                'plan_name' => $sub->plan->name ?? 'Your Plan',
                'amount'    => '£' . number_format((float) $sub->amount_gbp, 2),
                'date'      => now()->format('d M Y'),
            ]);
        }

        Log::info("Subscription {$sub->id} activated via Stripe checkout session {$session->id}");
    }

    private function handleInvoicePaid(Event $event): void
    {
        $invoice      = $event->data->object;
        $stripeSubId  = $invoice->subscription;

        $sub = ClientSubscription::where('stripe_subscription_id', $stripeSubId)->first();
        if (!$sub) return;

        $sub->update([
            'status'     => 'ACTIVE',
            'renewal_at' => now()->addMonth(),
            'ends_at'    => null,
        ]);

        Payment::create([
            'user_id'           => $sub->user_id,
            'subscription_id'   => $sub->id,
            'amount_gbp'        => round($invoice->amount_paid / 100, 2),
            'payment_method'    => 'STRIPE',
            'status'            => 'COMPLETED',
            'transaction_ref'   => $invoice->id,
            'gateway_reference' => $invoice->payment_intent,
            'paid_at'           => now(),
        ]);

        Invoice::create([
            'user_id'        => $sub->user_id,
            'subscription_id'=> $sub->id,
            'invoice_number' => 'INV-' . strtoupper(substr($invoice->id, -8)),
            'amount_gbp'     => round($invoice->amount_paid / 100, 2),
            'status'         => 'PAID',
            'issued_at'      => now(),
            'due_at'         => now(),
            'paid_at'        => now(),
            'notes'          => "Stripe invoice {$invoice->id}",
        ]);
    }

    private function handleInvoiceFailed(Event $event): void
    {
        $invoice     = $event->data->object;
        $stripeSubId = $invoice->subscription;

        $sub = ClientSubscription::where('stripe_subscription_id', $stripeSubId)->first();
        if (!$sub) return;

        $sub->update(['status' => 'SUSPENDED']);

        Payment::create([
            'user_id'         => $sub->user_id,
            'subscription_id' => $sub->id,
            'amount_gbp'      => round($invoice->amount_due / 100, 2),
            'payment_method'  => 'stripe',
            'status'          => 'FAILED',
            'transaction_ref' => $invoice->id,
            'notes'           => 'Payment failed — renewal could not be collected',
        ]);

        Log::warning("Subscription {$sub->id} suspended — invoice payment failed ({$invoice->id})");
    }

    private function handleSubscriptionCancelled(Event $event): void
    {
        $stripeSub = $event->data->object;

        $sub = ClientSubscription::where('stripe_subscription_id', $stripeSub->id)->first();
        if (!$sub) return;

        $sub->update([
            'status'  => 'CANCELLED',
            'ends_at' => now(),
        ]);
    }

    private function handleSubscriptionUpdated(Event $event): void
    {
        $stripeSub = $event->data->object;
        $status    = $stripeSub->status;

        $sub = ClientSubscription::where('stripe_subscription_id', $stripeSub->id)->first();
        if (!$sub) return;

        $appStatus = match($status) {
            'active'   => 'ACTIVE',
            'past_due' => 'SUSPENDED',
            'canceled' => 'CANCELLED',
            default    => $sub->status,
        };

        $sub->update(['status' => $appStatus]);
    }
}
