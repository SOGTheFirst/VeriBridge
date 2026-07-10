<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Service;
use App\Models\VerificationOrder;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Manages one-off verification and site-visit order placement,
 * Stripe Checkout for order payment, and post-payment confirmation.
 *
 * One-off orders go through their own Stripe Checkout path separate
 * from subscription checkout — metadata carries order_id not subscription_id.
 */
class VerificationOrderController extends Controller
{
    public function index()
    {
        // List all orders for the authenticated user
        // ...
    }

    public function create()
    {
        // Load available one-off services for the order form
        // ...
    }

    public function store(Request $request)
    {
        $request->validate([
            'service_id'  => 'required|exists:services,id',
            'location'    => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        // Create VerificationOrder in PENDING state
        // Send 'order-placed' email via EmailTemplateService
        // ...
    }

    public function show(VerificationOrder $order)
    {
        // Return order detail view with timeline and any attached reports
        // ...
    }

    public function checkout(VerificationOrder $order)
    {
        // Build Stripe Checkout Session for one-off order payment
        // Metadata: ['order_id' => $order->id, 'type' => 'one_off']
        // ...
    }

    public function paymentSuccess(Request $request)
    {
        $sessionId = $request->query('session_id');

        // Retrieve Stripe session to confirm payment
        // Resolve order from metadata['order_id']
        // Idempotency: skip if Payment already recorded for this session_id
        // Mark order CONFIRMED → record Payment
        // Send 'order-paid' email via EmailTemplateService
        // ...
    }
}
