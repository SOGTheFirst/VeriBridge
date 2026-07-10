<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $fillable = ['slug', 'subject', 'body', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /**
     * Built-in fallback templates used when no DB record exists for a slug.
     */
    private static array $defaults = [
        'password-reset-code' => [
            'subject' => 'Your Password Reset Code',
            'body'    => '<p>Hello {{user_name}},</p><p>Your verification code is: <strong>{{code}}</strong></p><p>It expires in {{expiry_minutes}} minutes.</p>',
        ],
        'welcome' => [
            'subject' => 'Welcome to {{site_name}}',
            'body'    => '<p>Hello {{user_name}},</p><p>Welcome to {{site_name}}. Your account is ready.</p>',
        ],

        // Project lifecycle
        'project-created' => [
            'subject' => 'Project Created — {{project_title}}',
            'body'    => '<p>Hello {{user_name}},</p><p>Your project <strong>{{project_title}}</strong> has been created successfully on {{site_name}}.</p><p>Next step: choose a plan to activate your oversight and unlock your dashboard.</p><p>If you have any questions, reply to this email or contact your advisor.</p>',
        ],
        'project-activated' => [
            'subject' => 'Your Project Is Now Live — {{project_title}}',
            'body'    => '<p>Hello {{user_name}},</p><p>Great news — your project <strong>{{project_title}}</strong> is now active and your oversight has begun.</p><p>Log in to your dashboard to track progress and review upcoming visits.</p>',
        ],

        // Orders
        'order-placed' => [
            'subject' => 'Order Received — {{service_name}}',
            'body'    => '<p>Hello {{user_name}},</p><p>We have received your order <strong>{{order_ref}}</strong> for <strong>{{service_name}}</strong> ({{amount}}) placed on {{date}}.</p><p>You will be redirected to complete payment. Once payment is confirmed your order will be activated and assigned to a team member.</p>',
        ],
        'order-paid' => [
            'subject' => 'Order Confirmed & In Progress — {{order_ref}}',
            'body'    => '<p>Hello {{user_name}},</p><p>Your payment of <strong>{{amount}}</strong> for order <strong>{{order_ref}}</strong> ({{service_name}}) has been received and confirmed on {{date}}.</p><p>Your order is now <strong>In Progress</strong>. Our team will be in touch shortly with next steps.</p>',
        ],
        'order-status-changed' => [
            'subject' => 'Order Update — {{order_ref}}',
            'body'    => '<p>Hello {{user_name}},</p><p>Your order <strong>{{order_ref}}</strong> has been updated to <strong>{{status}}</strong>.</p><p>Log in to your dashboard to view the latest details.</p>',
        ],

        // Subscriptions / plans
        'subscription-activated' => [
            'subject' => 'Plan Activated — {{plan_name}}',
            'body'    => '<p>Hello {{user_name}},</p><p>Your <strong>{{plan_name}}</strong> plan is now active. Payment of <strong>{{amount}}</strong> was received on {{date}}.</p><p>Your project dashboard is now live. Log in to start tracking your oversight.</p>',
        ],
        'subscription-confirmation' => [
            'subject' => 'Subscription Activated — {{site_name}}',
            'body'    => '<p>Hello {{user_name}},</p><p>Your <strong>{{plan_name}}</strong> subscription is now active.</p>',
        ],
        'order-confirmation' => [
            'subject' => 'Order Confirmed — {{site_name}}',
            'body'    => '<p>Hello {{user_name}},</p><p>Your order <strong>{{order_ref}}</strong> has been received and is being processed.</p>',
        ],

        // Reports
        'report-released' => [
            'subject' => 'New Report Available — {{project_title}}',
            'body'    => '<p>Hello {{user_name}},</p><p>A new oversight report for your project <strong>{{project_title}}</strong> has been submitted by your field team on {{date}}.</p><p>Log in to your dashboard to read the full findings and recommendations.</p>',
        ],
        'report-approved' => [
            'subject' => 'Report Approved — {{project_title}}',
            'body'    => '<p>Hello {{user_name}},</p><p>The oversight report for your project <strong>{{project_title}}</strong> has been reviewed and approved on {{date}}.</p><p>Log in to your dashboard to read the full findings.</p>',
        ],
    ];

    public static function getBySlug(string $slug): ?self
    {
        // Try DB first
        $template = static::where('slug', $slug)->where('is_active', true)->first();
        if ($template) {
            return $template;
        }

        // Fall back to hardcoded defaults
        if (isset(self::$defaults[$slug])) {
            $t          = new self();
            $t->slug    = $slug;
            $t->subject = self::$defaults[$slug]['subject'];
            $t->body    = self::$defaults[$slug]['body'];
            return $t;
        }

        // Generic fallback so callers never receive null
        $t          = new self();
        $t->slug    = $slug;
        $t->subject = 'Message from ' . config('app.name', 'VeriBridge');
        $t->body    = '<p>You have a new message from ' . config('app.name', 'VeriBridge') . '.</p>';
        return $t;
    }

    public function replaceShortcodes(array $data, string $field = 'body'): string
    {
        $output = $this->{$field} ?? '';
        foreach ($data as $key => $value) {
            $output = str_replace('{{' . $key . '}}', (string) $value, $output);
        }
        return $output;
    }
}
