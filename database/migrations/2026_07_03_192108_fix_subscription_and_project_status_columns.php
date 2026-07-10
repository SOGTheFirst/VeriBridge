<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Expand subscriptions.status enum to include PENDING and SUSPENDED
        \DB::statement("ALTER TABLE subscriptions MODIFY COLUMN status ENUM('PENDING','ACTIVE','PAUSED','SUSPENDED','CANCELLED','EXPIRED') NOT NULL DEFAULT 'ACTIVE'");

        // Make started_at nullable so PENDING subscriptions can be inserted before payment clears
        \DB::statement("ALTER TABLE subscriptions MODIFY COLUMN started_at DATETIME NULL DEFAULT NULL");
    }

    public function down(): void
    {
        \DB::statement("ALTER TABLE subscriptions MODIFY COLUMN status ENUM('ACTIVE','PAUSED','CANCELLED','EXPIRED') NOT NULL DEFAULT 'ACTIVE'");
        \DB::statement("ALTER TABLE subscriptions MODIFY COLUMN started_at DATETIME NOT NULL");
    }
};
