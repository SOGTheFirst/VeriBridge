<?php

namespace App\Services;

use App\Models\EmailTemplate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

/**
 * Transactional email dispatch service.
 *
 * Resolves templates by slug from the email_templates DB table,
 * falling back to hardcoded defaults in EmailTemplate::$defaults.
 * Replaces shortcodes (e.g. {{user_name}}, {{site_name}}) in subject and body
 * before dispatching via Laravel Mail.
 *
 * Usage:
 *   app(EmailTemplateService::class)->send($email, 'project-created', [
 *       'user_name'     => $user->fullname,
 *       'project_title' => $project->title,
 *       'site_name'     => config('app.name'),
 *   ]);
 */
class EmailTemplateService
{
    /**
     * Resolve template, substitute shortcodes, and dispatch email.
     */
    public function send(string $to, string $slug, array $vars = []): void
    {
        // Fetch template via EmailTemplate::getBySlug($slug)
        // Replace {{shortcode}} placeholders with $vars values
        // Send via Mail::html() or Mail::raw()
        // Log failures without throwing — fire-and-forget
        // ...
    }

    private function replaceShortcodes(string $text, array $vars): string
    {
        // Replace all {{key}} occurrences in $text using $vars map
        // ...
    }
}
