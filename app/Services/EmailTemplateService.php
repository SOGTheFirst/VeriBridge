<?php

namespace App\Services;

use App\Models\EmailTemplate;
use App\Mail\DynamicMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EmailTemplateService
{
    /**
     * Send a templated email to one or more addresses.
     *
     * @param string|array $to
     * @param string       $slug  Template slug (e.g. 'welcome', 'password-reset-code')
     * @param array        $data  Shortcode replacements: ['name' => 'John', ...]
     */
    public function send(string|array $to, string $slug, array $data = []): void
    {
        try {
            $template = EmailTemplate::getBySlug($slug);
            $subject  = $template->replaceShortcodes($data, 'subject');
            $body     = $template->replaceShortcodes($data, 'body');

            Mail::to($to)->send(new DynamicMail($subject, $body));
        } catch (\Exception $e) {
            Log::error("EmailTemplateService: failed sending '{$slug}' email", [
                'error' => $e->getMessage(),
                'to'    => $to,
            ]);
        }
    }

    /**
     * Render a template and return [subject, body] without sending.
     */
    public function render(string $slug, array $data = []): array
    {
        $template = EmailTemplate::getBySlug($slug);
        return [
            'subject' => $template->replaceShortcodes($data, 'subject'),
            'body'    => $template->replaceShortcodes($data, 'body'),
        ];
    }
}
