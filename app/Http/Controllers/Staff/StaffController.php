<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\VerificationOrder;
use App\Models\VerificationReport;
use Illuminate\Http\Request;

/**
 * Staff portal — field agents and internal reviewers.
 *
 * Authenticated via the `staff` guard with `active` middleware.
 * Staff can view assigned projects, submit reports, and update order status.
 * Report status changes trigger client email notifications via a Model observer.
 */
class StaffController extends Controller
{
    public function dashboard()
    {
        // Overview: assigned projects, pending orders, recent reports
        // ...
    }

    public function projects()
    {
        // List projects assigned to this staff member
        // ...
    }

    public function orders()
    {
        // List verification orders in queue for field action
        // ...
    }

    public function showOrder(VerificationOrder $order)
    {
        // Order detail with client info and project context
        // ...
    }

    public function updateOrderStatus(Request $request, VerificationOrder $order)
    {
        $request->validate([
            'status' => 'required|in:CONFIRMED,IN_PROGRESS,COMPLETED,CANCELLED',
        ]);
        // Update order status; triggers observer if applicable
        // ...
    }

    public function submitReport(Request $request, VerificationOrder $order)
    {
        $request->validate([
            'summary'     => 'required|string',
            'findings'    => 'required|string',
            'status'      => 'required|in:SUBMITTED,DRAFT',
            'attachments' => 'nullable|array',
        ]);
        // Create VerificationReport; status=SUBMITTED triggers client email observer
        // ...
    }
}
