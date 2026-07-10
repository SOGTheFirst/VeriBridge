<?php

namespace App\Http\Controllers\User;

use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\VerificationOrder;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Stripe\StripeClient;

class VerificationOrderController extends Controller
{
    private function stripe(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }

    public function index()
    {
        $pt     = 'Verification Orders';
        $orders = VerificationOrder::where('user_id', auth()->id())
            ->with(['service', 'assignedStaff'])
            ->latest()
            ->get();

        return view(temp('user.orders'), compact('pt', 'orders'));
    }

    public function create()
    {
        $pt = 'Book a Service';

        $servicesByCategory = ServiceCategory::where('is_active', true)
            ->whereHas('services', fn($q) => $q->where('is_active', true)->where('service_type', 'ONE_OFF'))
            ->with(['services' => fn($q) => $q->where('is_active', true)->where('service_type', 'ONE_OFF')->orderBy('base_price')])
            ->get();

        // Flat list kept for backward-compatible validation
        $services = Service::where('is_active', true)
            ->where('service_type', 'ONE_OFF')
            ->orderBy('base_price')
            ->get();

        return view(temp('user.orders-create'), compact('pt', 'services', 'servicesByCategory'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'service_id'     => 'required|exists:services,id',
            'title'          => 'required|string|max:255',
            'description'    => 'required|string',
            'location'       => 'nullable|string|max:255',
            'scheduled_date' => 'nullable|date',
        ]);

        $user    = auth()->user();
        $service = Service::findOrFail($request->service_id);
        $uuid    = $request->route('uuid');

        $order = VerificationOrder::create([
            'user_id'        => $user->id,
            'service_id'     => $service->id,
            'order_type'     => 'ONE_OFF',
            'status'         => 'PENDING',
            'payment_status' => 'UNPAID',
            'title'          => $request->title,
            'description'    => $request->description,
            'location'       => $request->location,
            'scheduled_date' => $request->scheduled_date,
            'cost_gbp'       => $service->base_price,
        ]);

        app(EmailTemplateService::class)->send($user->email, 'order-placed', [
            'user_name'    => $user->fullname,
            'site_name'    => config('app.name'),
            'order_ref'    => '#' . $order->id,
            'service_name' => $service->name,
            'amount'       => '£' . number_format((float) $service->base_price, 2),
            'date'         => now()->format('d M Y'),
        ]);

        $successUrl = route('user.orders.payment-success', ['uuid' => $uuid]) . '?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl  = route('user.orders.show', ['uuid' => $uuid, 'order' => $order->id]);

        try {
            $session = $this->stripe()->checkout->sessions->create([
                'mode'           => 'payment',
                'currency'       => 'gbp',
                'customer_email' => $user->email,
                'line_items'     => [[
                    'price_data' => [
                        'currency'     => 'gbp',
                        'unit_amount'  => (int) round($service->base_price * 100),
                        'product_data' => [
                            'name'        => $service->name,
                            'description' => $order->description,
                        ],
                    ],
                    'quantity' => 1,
                ]],
                'success_url' => $successUrl,
                'cancel_url'  => $cancelUrl,
                'metadata'    => [
                    'type'     => 'order',
                    'order_id' => $order->id,
                    'user_id'  => $user->id,
                ],
            ]);

            $order->update(['stripe_session_id' => $session->id]);

            return redirect($session->url);

        } catch (\Exception $e) {
            $order->delete();
            return back()->withErrors(['stripe' => 'Could not initiate payment: ' . $e->getMessage()])->withInput();
        }
    }

    public function show($order)
    {
        $pt    = 'Order Details';
        $order = VerificationOrder::where('user_id', auth()->id())
            ->with(['service', 'reports'])
            ->findOrFail($order);

        return view(temp('user.orders-show'), compact('pt', 'order'));
    }

    /**
     * Stripe redirects here after successful one-time order payment.
     * Reliable fallback when the webhook hasn't fired yet (e.g. localhost).
     */
    public function paymentSuccess(Request $request)
    {
        $user      = auth()->user();
        $pt        = 'Order Confirmed';
        $sessionId = $request->get('session_id');
        $order     = null;

        if ($sessionId) {
            $order = VerificationOrder::where('user_id', $user->id)
                ->where('stripe_session_id', $sessionId)
                ->with('service')
                ->first();

            // Fallback: verify via Stripe API and locate by metadata
            if (!$order) {
                try {
                    $stripeSession = $this->stripe()->checkout->sessions->retrieve($sessionId);
                    if ($stripeSession->status === 'complete') {
                        $orderId = $stripeSession->metadata->order_id ?? null;
                        if ($orderId) {
                            $order = VerificationOrder::where('user_id', $user->id)
                                ->with('service')
                                ->find($orderId);
                            if ($order) {
                                $order->update(['stripe_session_id' => $sessionId]);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning("VerificationOrderController::paymentSuccess — could not retrieve Stripe session {$sessionId}: " . $e->getMessage());
                }
            }
        }

        $activated = false;

        if ($order) {
            // Atomic update — only proceeds if status is still UNPAID, preventing double-processing
            $affected = VerificationOrder::where('id', $order->id)
                ->where('payment_status', 'UNPAID')
                ->update([
                    'payment_status' => 'PAID',
                    'status'         => 'IN_PROGRESS',
                ]);

            $activated = $affected > 0;

            if ($activated) {
                // Activate the user's project
                $project = $user->projects()->where('status', 'DRAFT')->latest()->first()
                        ?? $user->projects()->latest()->first();

                if ($project && $project->status !== 'ACTIVE') {
                    $project->update(['status' => 'ACTIVE']);
                }
                if (!$user->active_project_id && $project) {
                    $user->update(['active_project_id' => $project->id]);
                }

                // Create payment record if the webhook hasn't done it yet
                if (!Payment::where('transaction_ref', $sessionId)->exists()) {
                    Payment::create([
                        'user_id'           => $order->user_id,
                        'order_id'          => $order->id,
                        'amount_gbp'        => $order->cost_gbp,
                        'payment_method'    => 'STRIPE',
                        'status'            => 'COMPLETED',
                        'transaction_ref'   => $sessionId,
                        'gateway_reference' => $sessionId,
                        'paid_at'           => now(),
                    ]);
                }

                $order->refresh();

                app(EmailTemplateService::class)->send($user->email, 'order-paid', [
                    'user_name'    => $user->fullname,
                    'site_name'    => config('app.name'),
                    'order_ref'    => '#' . $order->id,
                    'service_name' => $order->service->name ?? 'Service',
                    'amount'       => '£' . number_format((float) $order->cost_gbp, 2),
                    'date'         => now()->format('d M Y'),
                ]);
            } else {
                $order->refresh();
            }
        }

        return view(temp('user.orders-payment-success'), compact('pt', 'order'));
    }
}
