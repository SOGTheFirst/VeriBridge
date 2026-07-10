<?php

namespace App\Http\Controllers\Control;

use App\Http\Controllers\Controller;
use App\Models\ClientSubscription;
use App\Models\Project;
use App\Models\User;
use App\Models\VerificationOrder;
use Illuminate\Http\Request;

/**
 * Admin / control-panel management controller.
 *
 * Authenticated via the `control` guard with `active` middleware.
 * Full visibility over clients, projects, orders, and system metrics.
 */
class ManagementController extends Controller
{
    public function dashboard()
    {
        // Platform-wide KPIs: total clients, active subscriptions, revenue MRR
        // ...
    }

    public function clients()
    {
        // Paginated client list with subscription status and last activity
        // ...
    }

    public function showClient(User $user)
    {
        // Client profile with full subscription history and project list
        // ...
    }

    public function orders()
    {
        // All verification orders across the platform with status filters
        // ...
    }

    public function settings()
    {
        // System settings form (contact details, social links, site URL)
        // ...
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'site_url'      => 'required|url',
            'contact_email' => 'required|email',
            'contact_phone' => 'nullable|string',
            'address'       => 'nullable|string',
        ]);
        // Persist to the Settings model and clear the `site_settings` cache key
        // ...
    }
}
