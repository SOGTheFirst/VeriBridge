<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Service;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;

/**
 * Manages client project creation, viewing, and custom stat ingestion.
 * Each authenticated user may hold one active project per subscription.
 */
class ProjectController extends Controller
{
    public function index()
    {
        // List all projects for the authenticated user
        // ...
    }

    public function create()
    {
        // Render project creation form
        // ...
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'location'    => 'required|string|max:255',
            'type'        => 'required|string',
        ]);

        // Create project linked to authenticated user's active subscription
        // Dispatch 'project-created' email via EmailTemplateService
        // ...
    }

    public function show(Project $project)
    {
        // Return project detail view with reports, stats, and latest oversight score
        // ...
    }

    public function customStats(Request $request, Project $project)
    {
        // Validate and upsert custom KPI data points for the project
        // ...
    }
}
