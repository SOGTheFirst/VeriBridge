<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->string('favicon')->nullable();
            $table->text('description')->nullable();
            $table->string('site_url')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('address')->nullable();
            $table->json('seo')->nullable();
            $table->json('email_templates')->nullable();
            $table->json('email_config')->nullable();
            $table->json('social_links')->nullable();
            $table->string('template')->default('main');
            $table->integer('ev')->default(0);
            $table->integer('sv')->default(0);
            $table->integer('maintenance')->default(0);
            $table->json('extra')->nullable();
            $table->timestamps();

            // Branding
            $table->string('primary_color')->default('#592C7D');
            $table->string('secondary_color')->default('#CDA349');
            $table->string('accent_color')->default('#4ade80');

            // SEO
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 160)->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->string('og_image')->nullable();
            $table->string('google_analytics', 50)->nullable();
            $table->string('google_tag_manager', 50)->nullable();
            $table->string('facebook_pixel', 50)->nullable();
            $table->text('custom_head_code')->nullable();
            $table->text('robots_txt')->nullable();
            $table->text('maintenance_message')->nullable();

            // Social Links
            $table->string('facebook')->nullable();
            $table->string('twitter')->nullable();
            $table->string('instagram')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('youtube')->nullable();
            $table->string('whatsapp')->nullable();

            // Payment Settings
            $table->string('currency')->default('USD');
            $table->string('currency_symbol')->default('$');
            $table->decimal('deposit_fee_percent', 5, 2)->default(0);
            $table->decimal('deposit_fee_fixed', 10, 2)->default(0);
            $table->decimal('deposit_min_amount', 10, 2)->default(0);
            $table->decimal('deposit_max_amount', 10, 2)->default(0);
            $table->decimal('withdrawal_fee_percent', 5, 2)->default(0);
            $table->decimal('withdrawal_fee_fixed', 10, 2)->default(0);
            $table->decimal('withdrawal_min_amount', 10, 2)->default(0);
            $table->decimal('withdrawal_max_amount', 10, 2)->default(0);

            // System Settings
            $table->string('timezone')->default('UTC');
            $table->boolean('registration_enabled')->default(1);
            $table->boolean('email_verification')->default(0);
            $table->boolean('kyc_verification')->default(0);
            $table->boolean('two_factor_auth')->default(0);
            $table->boolean('force_ssl')->default(1);
            $table->boolean('recaptcha_enabled')->default(0);
            $table->string('recaptcha_site_key')->nullable();
            $table->string('recaptcha_secret_key')->nullable();

            // Password Policy
            $table->integer('min_password_length')->default(8);
            $table->integer('password_expiry')->default(0);
            $table->boolean('require_uppercase')->default(1);
            $table->boolean('require_lowercase')->default(1);
            $table->boolean('require_number')->default(1);
            $table->boolean('require_special')->default(0);

            // Security
            $table->integer('max_login_attempts')->default(5);
            $table->integer('lockout_duration')->default(15);
            $table->integer('session_timeout')->default(60);
            $table->boolean('single_session')->default(0);

            // KYC Settings
            $table->boolean('kyc_for_withdrawal')->default(1);
            $table->boolean('kyc_id_card')->default(1);
            $table->boolean('kyc_selfie')->default(1);
            $table->boolean('kyc_address')->default(0);

            // Withdrawal Settings
            $table->decimal('min_withdrawal', 15, 2)->default(10);
            $table->decimal('max_withdrawal', 15, 2)->default(10000);
            $table->string('withdrawal_processing')->default('manual');
            $table->boolean('withdrawal_pin')->default(0);

            // Deposit Settings
            $table->decimal('min_deposit', 15, 2)->default(1);
            $table->decimal('max_deposit', 15, 2)->default(100000);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
