<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class VeriBridgeServicesSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Category 1: One-Time Verification Services ───────────────────────
        $oneOffCategory = ServiceCategory::updateOrCreate(
            ['slug' => 'one-time-verification'],
            [
                'name' => 'One-Time Verification',
                'description' => 'Single independent verification visits for clients who need a confirmed, evidence-backed picture of a specific business, supplier, or project before committing.',
                'is_active' => true,
            ]
        );

        // Business Verification Visit — £149 to £299
        Service::updateOrCreate(
            ['slug' => 'business-verification-visit'],
            [
                'category_id' => $oneOffCategory->id,
                'name' => 'Business Verification Visit',
                'description' => 'A physical business inspection to confirm operational activity, verify staff presence, and document real conditions with photos and video. Priced from £149 to £299 depending on location and scope.',
                'service_type' => 'ONE_OFF',
                'base_price' => 149.00,
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        // Supplier / Partner Verification — £199 to £399
        Service::updateOrCreate(
            ['slug' => 'supplier-partner-verification'],
            [
                'category_id' => $oneOffCategory->id,
                'name' => 'Supplier / Partner Verification',
                'description' => 'Independent verification of a supplier, business partner, or African market contact. Confirms legitimacy, physical location, and operational reality before you commit to a relationship. Priced from £199 to £399.',
                'service_type' => 'ONE_OFF',
                'base_price' => 199.00,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        // Keep build-progress-verification active for existing references
        Service::where('slug', 'build-progress-verification')->update(['is_active' => false]);
        Service::where('slug', 'pre-fund-release-check')->update(['is_active' => false]);
        Service::where('slug', 'contractor-accountability-monitoring')->update(['is_active' => false]);
        Service::where('slug', 'specialized-inspections')->update(['is_active' => false]);

        // ─── Category 2: Monthly Business Plans ───────────────────────────────
        $subscriptionCategory = ServiceCategory::updateOrCreate(
            ['slug' => 'monthly-business-plans'],
            [
                'name' => 'Monthly Business Plans',
                'description' => 'Regular, scheduled oversight for diaspora-owned businesses that need consistent independent verification, professional reporting, and priority support on an ongoing basis.',
                'is_active' => true,
            ]
        );

        // Deactivate old category slugs
        ServiceCategory::whereIn('slug', [
            'business-oversight-subscriptions',
            'ongoing-oversight-subscriptions',
        ])->update(['is_active' => false]);

        $plansService = Service::updateOrCreate(
            ['slug' => 'monthly-business-oversight'],
            [
                'category_id' => $subscriptionCategory->id,
                'name' => 'Monthly Business Oversight',
                'description' => 'Choose the level of monthly oversight that fits your business. From basic monthly verification to weekly premium monitoring with a dedicated contact.',
                'service_type' => 'SUBSCRIPTION',
                'base_price' => 79.00,
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        // Deactivate old service and its plans
        $oldService = Service::where('slug', 'ongoing-oversight-subscription')->first();
        if ($oldService) {
            SubscriptionPlan::where('service_id', $oldService->id)->update(['is_active' => false]);
            $oldService->update(['is_active' => false]);
        }

        // Plan 1: Business Verify Plan — £79/month
        SubscriptionPlan::updateOrCreate(
            ['service_id' => $plansService->id, 'name' => 'Business Verify'],
            [
                'name' => 'Business Verify',
                'description' => 'Monthly verification and basic compliance support for small businesses that need credibility and occasional oversight.',
                'price_gbp' => 79.00,
                'billing_cycle' => 'MONTHLY',
                'check_frequency_days' => 30,
                'reports_per_cycle' => 1,
                'features' => [
                    'permissions' => ['site-visits'],
                    'items' => [
                        'Monthly operational verification visit',
                        'Business activity confirmation',
                        'Photo and video evidence',
                        'Basic compliance observations',
                        'Verification report delivered monthly',
                        'WhatsApp and email support',
                        'Brand credibility support',
                    ],
                ],
                'is_active' => true,
            ]
        );

        // Plan 2: Business Monitoring Plan — £199/month
        SubscriptionPlan::updateOrCreate(
            ['service_id' => $plansService->id, 'name' => 'Business Monitoring'],
            [
                'name' => 'Business Monitoring',
                'description' => 'Two monitoring visits per month for growing businesses, remote owners, and active operations that need regular eyes on the ground.',
                'price_gbp' => 199.00,
                'billing_cycle' => 'MONTHLY',
                'check_frequency_days' => 14,
                'reports_per_cycle' => 2,
                'features' => [
                    'permissions' => ['site-visits', 'analytics', 'oversight'],
                    'items' => [
                        '2 monitoring visits per month',
                        'Operational activity reporting',
                        'Staff presence verification',
                        'Customer flow observations',
                        'Photo and video updates',
                        'Incident reporting',
                        'Business environment checks',
                        'Priority communication support',
                        'Monthly monitoring summary',
                        'Analytics dashboard access',
                        'Live oversight view',
                    ],
                ],
                'is_active' => true,
            ]
        );

        // Plan 3: Business Oversight Premium — £499/month
        SubscriptionPlan::updateOrCreate(
            ['service_id' => $plansService->id, 'name' => 'Business Oversight Premium'],
            [
                'name' => 'Business Oversight Premium',
                'description' => 'Weekly monitoring for high-value operations, overseas business owners, and investors who need complete operational accountability.',
                'price_gbp' => 499.00,
                'billing_cycle' => 'MONTHLY',
                'check_frequency_days' => 7,
                'reports_per_cycle' => 4,
                'features' => [
                    'permissions' => ['site-visits', 'analytics', 'oversight', 'bridge-ai', 'multi-project'],
                    'items' => [
                        'Weekly monitoring visits',
                        'Detailed operational reports',
                        'Video walkthrough documentation',
                        'Staff and operational accountability checks',
                        'Escalation alerts for concerns',
                        'Priority emergency response',
                        'Custom verification requests',
                        'Investor and partner confidence reporting',
                        'Dedicated VeriBridge support contact',
                        'Tailored oversight strategy',
                        'Bridge AI access',
                        'Multi-project management',
                    ],
                ],
                'is_active' => true,
            ]
        );

        // Plan 4: Investor Confidence Oversight — £750+/month (Custom)
        SubscriptionPlan::updateOrCreate(
            ['service_id' => $plansService->id, 'name' => 'Investor Confidence Oversight'],
            [
                'name' => 'Investor Confidence Oversight',
                'description' => 'Custom-priced enterprise oversight for construction firms, NGOs, overseas investors, franchises, and multi-location businesses. Requires a tailored quote.',
                'price_gbp' => 750.00,
                'billing_cycle' => 'MONTHLY',
                'check_frequency_days' => 7,
                'reports_per_cycle' => 4,
                'features' => [
                    'permissions' => ['site-visits', 'analytics', 'oversight', 'bridge-ai', 'multi-project', 'priority-support'],
                    'items' => [
                        'Custom visit schedule based on your requirements',
                        'Multi-site and multi-location coverage',
                        'Board-level and investor-ready reporting',
                        'Franchise and NGO accountability oversight',
                        'Full operational compliance documentation',
                        'Senior VeriBridge account director assigned',
                        'Emergency deployment capability',
                        'Pricing based on individual business requirements',
                        'Full Bridge AI access',
                        'Unlimited project management',
                        'Priority support and dedicated contact',
                    ],
                ],
                'is_active' => true,
            ]
        );

        // Deactivate any remaining old plans by name
        SubscriptionPlan::whereIn('name', ['Basic', 'Standard', 'Premium', 'Verify', 'Protect', 'Monitor'])
            ->update(['is_active' => false]);

        $this->command->info('VeriBridge pricing updated: Business Verify £79/mo, Business Monitoring £199/mo, Business Oversight Premium £499/mo, Investor Confidence £750+/mo, One-off visits from £149.');
    }
}
