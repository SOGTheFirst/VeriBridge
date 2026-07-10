<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

/**
 * Seeds the ElderCare Oversight service vertical:
 * categories, one-off wellbeing visit services, and monthly care packages.
 *
 * Run: php artisan db:seed --class=ElderCareSeeder
 */
class ElderCareSeeder extends Seeder
{
    public function run(): void
    {
        // Creates ServiceCategory: ElderCare Oversight (slug: eldercare-oversight)
        //
        // One-off visit services:
        //   Standard Wellbeing Visit  £75   (45–60 min)
        //   Extended Wellbeing Visit  £120  (90 min)
        //   Premium Wellbeing Visit   £175  (2 hours)
        //   Hospital Wellbeing Visit  £95   (30–90 min)
        //   Appointment Accompaniment £95
        //
        // Monthly care packages (features JSON):
        //   Silver Package   £199/mo  permissions: [wellbeing-visits, family-reports, welfare-monitoring]
        //   Gold Package     £399/mo  permissions: [..., appointment-support, priority-comms]
        //   Platinum Package £0       contact-only, never sent to Stripe
        //
        // ...
    }
}
