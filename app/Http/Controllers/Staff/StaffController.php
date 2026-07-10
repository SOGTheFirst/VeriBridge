<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\SubscriptionPlan;
use App\Models\VerificationOrder;
use App\Services\StaffDashboardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class StaffController extends Controller
{
    public function __construct(private readonly StaffDashboardService $dashboardService)
    {
    }

    public function index()
    {
        $staff = Auth::guard('staff')->user();
        $stats = $this->dashboardService->stats($staff);

        $recentOrders = Schema::hasTable('verification_orders')
            ? VerificationOrder::with(['user', 'service'])
                ->where('assigned_staff_id', $staff->id)
                ->latest()
                ->limit(8)
                ->get()
            : collect();

        return view('staff.dashboard', compact('staff', 'stats', 'recentOrders'));
    }

    public function orders()
    {
        $staff = Auth::guard('staff')->user();
        $orders = Schema::hasTable('verification_orders')
            ? VerificationOrder::with(['user', 'service'])
                ->where('assigned_staff_id', $staff->id)
                ->latest()
                ->paginate(20)
            : collect();

        return view('staff.orders', compact('staff', 'orders'));
    }

    public function reports()
    {
        $staff = Auth::guard('staff')->user();
        return view('staff.reports', compact('staff'));
    }

    public function services()
    {
        $staff   = Auth::guard('staff')->user();
        $services = Schema::hasTable('services')
            ? Service::where('is_active', true)->with('category')->get()
            : collect();

        return view('staff.services', compact('staff', 'services'));
    }

    public function packages()
    {
        $staff  = Auth::guard('staff')->user();
        $plans  = Schema::hasTable('subscription_plans')
            ? SubscriptionPlan::where('is_active', true)->with('service')->orderBy('price_gbp')->get()
            : collect();

        return view('staff.packages', compact('staff', 'plans'));
    }
}
