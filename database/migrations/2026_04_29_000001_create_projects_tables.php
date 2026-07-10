<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('projects')) {
            Schema::create('projects', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('user_id'); // No FK constraint
                $table->unsignedBigInteger('service_id'); // No FK constraint
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('location')->nullable();
                $table->enum('status', ['DRAFT', 'ACTIVE', 'ON_HOLD', 'COMPLETED', 'CANCELLED'])->default('DRAFT');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('project_data')) {
            Schema::create('project_data', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id'); // No FK constraint
                $table->string('data_type');
                $table->string('name');
                $table->string('variable_key')->nullable();
                $table->longText('value_text')->nullable();
                $table->integer('value_number')->nullable();
                $table->json('value_json')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_sensitive')->default(false);
                $table->enum('status', ['excellent', 'good', 'average', 'issue', 'confusing', 'critical'])->default('good');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_data');
        Schema::dropIfExists('projects');
    }
};