<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class ElderCareSeeder extends Seeder
{
    public function run(): void
    {
        // ─── ElderCare Oversight Category ────────────────────────────────────
        $category = ServiceCategory::updateOrCreate(
            ['slug' => 'eldercare-oversight'],
            [
                'name'        => 'ElderCare Oversight',
                'description' => 'Independent wellbeing monitoring, companionship, family reporting, and welfare oversight for elderly individuals across the UK. Giving families peace of mind when they cannot always be physically present.',
                'is_active'   => true,
            ]
        );

        // ─── One-Off Wellbeing Visit Services ────────────────────────────────
        Service::updateOrCreate(
            ['slug' => 'standard-wellbeing-visit'],
            [
                'category_id'  => $category->id,
                'name'         => 'Standard Wellbeing Visit',
                'description'  => 'A 45–60 minute structured wellbeing visit including welfare check, friendly conversation, home environment observation, and a full family wellbeing report.',
                'service_type' => 'ONE_OFF',
                'base_price'   => 75.00,
                'is_active'    => true,
                'sort_order'   => 0,
            ]
        );

        Service::updateOrCreate(
            ['slug' => 'extended-wellbeing-visit'],
            [
                'category_id'  => $category->id,
                'name'         => 'Extended Wellbeing Visit',
                'description'  => 'A 90-minute visit with additional time for social activities such as walks, card games, shopping, or video calls with family. Full wellbeing report included.',
                'service_type' => 'ONE_OFF',
                'base_price'   => 120.00,
                'is_active'    => true,
                'sort_order'   => 1,
            ]
        );

        Service::updateOrCreate(
            ['slug' => 'premium-wellbeing-visit'],
            [
                'category_id'  => $category->id,
                'name'         => 'Premium Wellbeing Visit',
                'description'  => 'A 2-hour immersive visit including extended companionship, community engagement, social activities, and a comprehensive family wellbeing report with photos.',
                'service_type' => 'ONE_OFF',
                'base_price'   => 175.00,
                'is_active'    => true,
                'sort_order'   => 2,
            ]
        );

        Service::updateOrCreate(
            ['slug' => 'hospital-wellbeing-visit'],
            [
                'category_id'  => $category->id,
                'name'         => 'Hospital Wellbeing Visit',
                'description'  => 'An independent visit to an elderly loved one in hospital (30–90 minutes). Provides welfare updates, emotional support, and a family report on their condition and environment.',
                'service_type' => 'ONE_OFF',
                'base_price'   => 95.00,
                'is_active'    => true,
                'sort_order'   => 3,
            ]
        );

        Service::updateOrCreate(
            ['slug' => 'appointment-accompaniment'],
            [
                'category_id'  => $category->id,
                'name'         => 'Appointment Accompaniment',
                'description'  => 'Accompaniment to medical, dental, or other appointments. Provides support during the appointment and a full family update afterwards. Duration varies by appointment.',
                'service_type' => 'ONE_OFF',
                'base_price'   => 95.00,
                'is_active'    => true,
                'sort_order'   => 4,
            ]
        );

        // ─── Monthly ElderCare Subscription Service ───────────────────────────
        $elderService = Service::updateOrCreate(
            ['slug' => 'eldercare-monthly-packages'],
            [
                'category_id'  => $category->id,
                'name'         => 'ElderCare Monthly Packages',
                'description'  => 'Choose the level of monthly wellbeing oversight that suits your family. From weekly visits to twice-weekly monitoring with priority family communication.',
                'service_type' => 'SUBSCRIPTION',
                'base_price'   => 199.00,
                'is_active'    => true,
                'sort_order'   => 5,
            ]
        );

        // ─── Plan 1: Silver Package — £199/month ──────────────────────────────
        SubscriptionPlan::updateOrCreate(
            ['service_id' => $elderService->id, 'name' => 'Silver Package'],
            [
                'name'                  => 'Silver Package',
                'description'           => 'Weekly wellbeing visits with family reporting and welfare monitoring. Ideal for elderly individuals living independently who would benefit from regular compassionate contact.',
                'price_gbp'             => 199.00,
                'billing_cycle'         => 'MONTHLY',
                'check_frequency_days'  => 7,
                'reports_per_cycle'     => 4,
                'features'              => [
                    'permissions' => ['wellbeing-visits', 'family-reports', 'welfare-monitoring'],
                    'items'       => [
                        'Weekly wellbeing visit (45–60 min)',
                        'Structured family wellbeing report after each visit',
                        'Home environment observation',
                        'Emotional wellbeing assessment',
                        'Email and WhatsApp family updates',
                        'Welfare monitoring and concern escalation',
                        'Social companionship and activities',
                    ],
                ],
                'is_active'             => true,
            ]
        );

        // ─── Plan 2: Gold Package — £399/month ───────────────────────────────
        SubscriptionPlan::updateOrCreate(
            ['service_id' => $elderService->id, 'name' => 'Gold Package'],
            [
                'name'                  => 'Gold Package',
                'description'           => 'Twice-weekly visits with priority family communication, enhanced reporting, appointment accompaniment support, and hospital visit capability.',
                'price_gbp'             => 399.00,
                'billing_cycle'         => 'MONTHLY',
                'check_frequency_days'  => 4,
                'reports_per_cycle'     => 8,
                'features'              => [
                    'permissions' => ['wellbeing-visits', 'family-reports', 'welfare-monitoring', 'appointment-support', 'priority-comms'],
                    'items'       => [
                        'Twice-weekly wellbeing visits',
                        'Priority family communication',
                        'Enhanced wellbeing reporting with photos',
                        'Appointment accompaniment support',
                        'Hospital visit support',
                        'Community outings and social engagement',
                        'Video call facilitation with family',
                        'Welfare monitoring and emergency escalation',
                        'Monthly wellbeing trend summary',
                    ],
                ],
                'is_active'             => true,
            ]
        );

        // ─── Plan 3: Platinum Package — Custom pricing ────────────────────────
        SubscriptionPlan::updateOrCreate(
            ['service_id' => $elderService->id, 'name' => 'Platinum Package'],
            [
                'name'                  => 'Platinum Package',
                'description'           => 'Bespoke wellbeing monitoring for families requiring the highest level of oversight. Multiple weekly visits, a dedicated family liaison, and fully tailored arrangements.',
                'price_gbp'             => 0.00,
                'billing_cycle'         => 'MONTHLY',
                'check_frequency_days'  => 2,
                'reports_per_cycle'     => 12,
                'features'              => [
                    'permissions' => ['wellbeing-visits', 'family-reports', 'welfare-monitoring', 'appointment-support', 'priority-comms', 'dedicated-liaison'],
                    'items'       => [
                        'Multiple weekly visits — tailored to your needs',
                        'Dedicated VeriBridge family liaison',
                        'Hospital oversight and appointment accompaniment',
                        'Bespoke wellbeing monitoring arrangements',
                        'Enhanced family reporting and video updates',
                        'Priority emergency escalation',
                        'Fully customised visit schedule',
                        'Community and social engagement programme',
                        'Pricing based on individual requirements',
                    ],
                ],
                'is_active'             => true,
            ]
        );

        $this->command->info('ElderCare Oversight seeded: Standard Visit £75, Extended £120, Premium £175, Hospital/Appointment £95, Silver £199/mo, Gold £399/mo, Platinum custom.');
    }
}
