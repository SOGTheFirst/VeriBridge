<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

/**
 * Seeds the Business Oversight service vertical:
 * categories, one-off services, and subscription plans with features JSON.
 *
 * Run: php artisan db:seed --class=VeriBridgeServicesSeeder
 */
class VeriBridgeServicesSeeder extends Seeder
{
    public function run(): void
    {
        // Creates ServiceCategory: Business Oversight (slug: business-oversight)
        //
        // One-off services:
        //   Business Verification Visit  £149–£299
        //   Supplier/Partner Verification £199–£399
        //
        // Subscription plans (features JSON: {"permissions":[...],"items":[...]}):
        //   Business Verify Plan         £79/mo   permissions: [site-visits]
        //   Business Monitoring Plan     £199/mo  permissions: [site-visits, analytics, oversight]
        //   Business Oversight Premium   £499/mo  permissions: [..., bridge-ai, multi-project]
        //   Investor Confidence Oversight £750/mo  permissions: [..., priority-support]
        //
        // ...
    }
}
