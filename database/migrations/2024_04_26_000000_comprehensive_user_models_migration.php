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
        // Do not recreate `users` table here.
        // Base users table is managed by the default Laravel migration.

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op for shared base tables.
    }
};
