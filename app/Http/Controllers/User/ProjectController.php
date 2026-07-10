<?php

namespace App\Http\Controllers\User;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Support\Str;


class ProjectController  
{
    public function index()
    {
        $pt  = 'My Projects';
        $projects = auth()->user()->projects()->latest()->get();
        return view(temp('user.projects.index'), compact('pt', 'projects'));
    }

    public function create()
    {
        $pt  = 'Create Project';
        $services = Service::where('is_active', true)->get();
        return view(temp('user.projects.create'), compact('pt', 'services'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'service_id' => 'required|exists:services,id',
            'description' => 'nullable|string|max:2000',
            'location' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $user    = auth()->user();
        $isFirst = $user->projects()->count() === 0;

        $baseSlug = Str::slug($request->title);
        $slug     = $baseSlug;
        $i        = 1;
        while (\App\Models\Project::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i++;
        }

        $project = $user->projects()->create([
            'uuid'        => Str::uuid(),
            'service_id'  => $request->service_id,
            'title'       => $request->title,
            'slug'        => $slug,
            'description' => $request->description,
            'location'    => $request->location,
            'start_date'  => $request->start_date,
            'end_date'    => $request->end_date,
            'status'      => 'DRAFT',
        ]);

        // Set as active project immediately so the portal shell loads correctly
        $user->update(['active_project_id' => $project->id]);

        app(EmailTemplateService::class)->send($user->email, 'project-created', [
            'user_name'     => $user->fullname,
            'site_name'     => config('app.name'),
            'project_title' => $project->title,
            'date'          => now()->format('d M Y'),
        ]);

        if ($isFirst) {
            // New user — send them straight to the pricing page to purchase a plan
            return redirect()
                ->route('user.subscriptions.pricing', ['uuid' => $project->uuid])
                ->with('onboarding', 'Your project has been created. Choose a plan to activate your oversight.');
        }

        return redirect()
            ->route('user.dashboard', ['uuid' => $project->uuid])
            ->with('success', 'Project created successfully.');
    }

    public function edit($project)
    {
        $project = auth()->user()->projects()->findOrFail($project);
        $pt = 'Edit Project';
        $services = Service::where('is_active', true)->get();
        return view(temp('user.projects.edit'), compact('pt', 'project', 'services'));
    }

    public function update(Request $request, $project)
    {
        $project = auth()->user()->projects()->findOrFail($project);

        $request->validate([
            'title' => 'required|string|max:255',
            'service_id' => 'required|exists:services,id',
            'description' => 'nullable|string|max:2000',
            'location' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $project->update([
            'service_id' => $request->service_id,
            'title' => $request->title,
            'description' => $request->description,
            'location' => $request->location,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        return redirect()->route('user.projects')->with('success', 'Project updated successfully.');
    }
}