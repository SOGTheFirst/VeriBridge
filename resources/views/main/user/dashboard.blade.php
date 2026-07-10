{{--
  User portal dashboard.

  Variables passed from MainController::dashboard():
    $project         — active Project (null for new subscribers)
    $customStats     — Collection<ProjectCustomStat>
    $oversightHealth — ['score' => int, 'label' => string, 'breakdown' => array]

  Sections:
    1. Welcome banner  — greeting, project title, quick-action buttons, data-point count
    2. KPI row         — loops $customStats, shows status badges and progress bars
    3. Oversight Health — donut chart + per-metric breakdown (hidden when $customStats empty)
    4. Recent Activity  — latest 5 reports or orders
--}}
@extends('main.layout.master')
@section('master')

{{-- 1. WELCOME BANNER --}}
<div class="welcome">
    {{-- ... --}}
    <div class="welcome-greeting">{{ greeting() }}, {{ auth()->user()->fullname }}</div>
    <div class="welcome-name">{{ $project->title ?? 'Your Project' }}</div>
    {{-- Quick actions: View Latest Report, Talk to Advisor --}}
    {{-- Right cluster: data point count + health score + project status --}}
</div>

{{-- 2. KPI ROW --}}
@if($customStats->isEmpty())
    {{-- Empty state: prompt to add first data point --}}
@else
    <div class="kpi-row">
        @foreach($customStats as $stat)
            {{-- Stat card: $stat->data_type label, $stat->value_text, status badge --}}
        @endforeach
    </div>
@endif

{{-- 3. OVERSIGHT HEALTH SCORE --}}
@if($customStats->isNotEmpty())
    <div class="health-section">
        {{-- Donut chart: $oversightHealth['score'] / 100 --}}
        {{-- Per-metric breakdown bars from $oversightHealth['breakdown'] --}}
    </div>
@else
    {{-- Empty-state card: "No metrics recorded yet" --}}
@endif

{{-- 4. RECENT ACTIVITY --}}
{{-- Latest reports / orders timeline --}}

@endsection
