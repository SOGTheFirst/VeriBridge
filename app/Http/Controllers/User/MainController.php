<?php

namespace App\Http\Controllers\User;
use Illuminate\Http\Request;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SubscriptionPlan;
use App\Models\VerificationOrder;
use App\Models\VerificationReport;


class MainController  
{
    public function dashboard($uuid = null)
    {
        $user = auth()->user();
        if ($uuid) {
            $project = $user->projects()->where('uuid', $uuid)->first();
            if ($project) {
                $user->active_project_id = $project->id;
                $user->save();
                $user = $user->fresh();
                auth()->setUser($user);
            }
        }

        // Gate: require payment (subscription or one-time order) before the dashboard is accessible
        if (!$user->hasPortalAccess()) {
            $uuid = $uuid ?? optional($user->activeProject)->uuid ?? optional($user->projects()->latest()->first())->uuid;
            return redirect()
                ->route('user.subscriptions.pricing', ['uuid' => $uuid])
                ->with('onboarding', 'Please choose a plan to activate your dashboard.');
        }

        $project = ($user->activeProject ?? $user->projects()->latest()->first())?->load('service');
        $customStats = $project ? $project->data()->orderBy('sort_order')->get() : collect();
        $oversightHealth = $this->calculateOversightHealth($customStats);

        $pt = 'Dashboard';
        return view(temp('user.dashboard'), compact('pt', 'user', 'project', 'customStats', 'oversightHealth'));
    }

    private function calculateOversightHealth($projectData)
    {
        // Status scoring
        $statusScores = [
            'excellent' => 100,
            'good' => 85,
            'average' => 65,
            'issue' => 40,
            'confusing' => 50,
            'critical' => 20,
        ];

        if ($projectData->isEmpty()) {
            return [
                'score' => 0,
                'percentage' => 0,
                'statusBreakdown' => [
                    'excellent' => 0,
                    'good' => 0,
                    'average' => 0,
                    'issue' => 0,
                    'confusing' => 0,
                    'critical' => 0,
                ]
            ];
        }

        $totalScore = 0;
        $statusCounts = [
            'excellent' => 0,
            'good' => 0,
            'average' => 0,
            'issue' => 0,
            'confusing' => 0,
            'critical' => 0,
        ];

        foreach ($projectData as $data) {
            $status = $data->status ?? 'average';
            $statusCounts[$status]++;
            $totalScore += $statusScores[$status] ?? 75;
        }

        $score = round($totalScore / $projectData->count());

        return [
            'score' => $score,
            'percentage' => $score,
            'statusBreakdown' => $statusCounts,
        ];
    }

    public function services($uuid = null)
    {
        $categories = ServiceCategory::where('is_active', true)
            ->with(['services' => function ($query) {
                $query->where('is_active', true)
                    ->withCount(['activePlans', 'projects'])
                    ->orderBy('sort_order');
            }])
            ->orderBy('name')
            ->get();

        $services = Service::where('is_active', true)
            ->with('category')
            ->withCount(['activePlans', 'projects'])
            ->orderBy('sort_order')
            ->get();

        $subscriptionServices = $services->where('service_type', 'SUBSCRIPTION')->count();
        $oneOffServices = $services->where('service_type', 'ONE_OFF')->count();

        $pt = 'Services';
        return view(temp('user.services'), compact('services', 'categories', 'subscriptionServices', 'oneOffServices', 'pt'));
    }

    public function packages($uuid = null)
    {
        $packages = SubscriptionPlan::where('is_active', true)
            ->with(['service.category'])
            ->orderBy('price_gbp')
            ->get();

        $groupedPackages = $packages->groupBy(fn ($plan) => $plan->service->name ?? 'General');

        $user = auth()->user();
        $activeSubscriptions = $user->subscriptions()->where('status', 'ACTIVE')->count();

        $pt = 'Packages';
        return view(temp('user.packages'), compact('packages', 'groupedPackages', 'activeSubscriptions', 'pt'));
    }

    public function orders()
    {
        $user = auth()->user();
        $orders = VerificationOrder::where('user_id', $user->id)
            ->with(['service', 'assignedStaff'])
            ->latest()
            ->paginate(20);
        $pt = 'Verification Orders';
        return view(temp('user.orders'), compact('orders', 'pt'));
    }

    public function reports()
    {
        $user = auth()->user();
        $reports = VerificationReport::whereHas('order', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with(['order.service'])
            ->latest()
            ->paginate(20);
        $pt = 'Reports';
        return view(temp('user.reports'), compact('reports', 'pt'));
    }

    public function show($report)
    {
        $user = auth()->user();
        $report = VerificationReport::whereKey($report)
            ->whereHas('order', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with(['order.service', 'evidence'])
            ->firstOrFail();

        $pt = 'Report Details';
        return view(temp('user.report-detail'), compact('pt', 'report'));
    }

    public function analytics($uuid = null)
    {
        $user = auth()->user();
        $project = $user->activeProject ?? $user->projects()->latest()->first();
        $pt = 'Analytics';
        
        // Get project data for analytics
        $customStats = $project ? $project->data : collect();
        $oversightHealth = $this->calculateOversightHealth($customStats);
        
        return view(temp('user.analytics'), compact('pt', 'user', 'project', 'customStats', 'oversightHealth'));
    }
}