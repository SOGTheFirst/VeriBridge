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
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('stripe_session_id')->nullable()->after('location');
            $table->string('stripe_customer_id')->nullable()->after('stripe_session_id');
            $table->string('stripe_subscription_id')->nullable()->after('stripe_customer_id');
            $table->index('stripe_session_id');
            $table->index('stripe_subscription_id');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex(['stripe_session_id']);
            $table->dropIndex(['stripe_subscription_id']);
            $table->dropColumn(['stripe_session_id', 'stripe_customer_id', 'stripe_subscription_id']);
        });
    }
};
