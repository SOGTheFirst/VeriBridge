<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for VeriBridge Oversight Services
     */
    public function up(): void
    {
        // Do not recreate `users` table in this migration.
        // It is owned by the framework base migration.

        // Service Categories Table
        if (!Schema::hasTable('service_categories')) {
            Schema::create('service_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique(); // "Property Oversight", "Business Oversight", etc.
                $table->text('description');
                $table->string('slug')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Services Table - Individual service offerings
        if (!Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('name'); // "Build Progress Verification", "Pre-Fund Release Check", etc.
                $table->text('description');
                $table->string('slug')->unique();
                $table->enum('service_type', ['ONE_OFF', 'SUBSCRIPTION'])->default('ONE_OFF');
                $table->decimal('base_price', 10, 2)->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // Subscription Plans Table
        if (!Schema::hasTable('subscription_plans')) {
            Schema::create('subscription_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('service_id');
                $table->string('name'); // "Basic", "Standard", "Premium"
                $table->text('description');
                $table->decimal('price_gbp', 10, 2);
                $table->enum('billing_cycle', ['MONTHLY', 'QUARTERLY', 'YEARLY'])->default('MONTHLY');
                $table->integer('check_frequency_days'); // 30 for monthly, 14 for bi-weekly, 7 for weekly
                $table->integer('reports_per_cycle');
                $table->json('features')->nullable(); // Array of included features
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Client Subscriptions Table
        if (!Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('service_id');
                $table->unsignedBigInteger('plan_id');
                $table->enum('status', ['ACTIVE', 'PAUSED', 'CANCELLED', 'EXPIRED'])->default('ACTIVE');
                $table->dateTime('started_at');
                $table->dateTime('ends_at')->nullable();
                $table->dateTime('renewal_at')->nullable();
                $table->decimal('amount_gbp', 10, 2);
                $table->text('project_description')->nullable();
                $table->string('location')->nullable(); // Nigeria property/business location
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Verification Tasks/Orders Table
        if (!Schema::hasTable('verification_orders')) {
            Schema::create('verification_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('service_id');
                $table->unsignedBigInteger('subscription_id')->nullable();
                $table->unsignedBigInteger('assigned_staff_id')->nullable();
                $table->enum('order_type', ['ONE_OFF', 'SCHEDULED'])->default('ONE_OFF');
                $table->enum('status', ['PENDING', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'])->default('PENDING');
                $table->string('title');
                $table->text('description');
                $table->text('location')->nullable(); // Property address in Nigeria
                $table->dateTime('scheduled_date')->nullable();
                $table->dateTime('completed_date')->nullable();
                $table->decimal('cost_gbp', 10, 2)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Verification Reports Table
        if (!Schema::hasTable('verification_reports')) {
            Schema::create('verification_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('created_by_staff_id');
                $table->text('findings');
                $table->text('recommendations')->nullable();
                $table->enum('status', ['DRAFT', 'SUBMITTED', 'APPROVED'])->default('DRAFT');
                $table->json('attachments')->nullable(); // Photo/video evidence
                $table->dateTime('submitted_at')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->timestamps();
            });
        }

        // Evidence/Attachments Table
        if (!Schema::hasTable('report_evidence')) {
            Schema::create('report_evidence', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('report_id');
                $table->string('file_path');
                $table->string('file_type'); // 'photo', 'video', 'document'
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        // Payments Table
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('subscription_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->decimal('amount_gbp', 10, 2);
                $table->enum('payment_method', ['CARD', 'BANK_TRANSFER', 'PAYPAL', 'STRIPE'])->default('CARD');
                $table->enum('status', ['PENDING', 'COMPLETED', 'FAILED', 'REFUNDED'])->default('PENDING');
                $table->string('transaction_ref')->unique();
                $table->string('gateway_reference')->nullable();
                $table->text('notes')->nullable();
                $table->dateTime('paid_at')->nullable();
                $table->timestamps();
            });
        }

        // Audit Log Table
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('action');
                $table->string('model');
                $table->unsignedBigInteger('model_id')->nullable();
                $table->json('changes')->nullable();
                $table->string('ip_address')->nullable();
                $table->timestamps();
            });
        }

        // Password Reset Tokens Table
        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        // Sessions Table
        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('report_evidence');
        Schema::dropIfExists('verification_reports');
        Schema::dropIfExists('verification_orders');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
    }
};
