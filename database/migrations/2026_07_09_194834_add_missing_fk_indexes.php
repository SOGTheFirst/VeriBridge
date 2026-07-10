<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $indexes = [
        'services'            => ['category_id'],
        'subscription_plans'  => ['service_id'],
        'subscriptions'       => ['user_id', 'service_id', 'plan_id'],
        'verification_orders' => ['user_id', 'service_id', 'subscription_id', 'assigned_staff_id'],
        'verification_reports'=> ['order_id', 'created_by_staff_id'],
        'report_evidence'     => ['report_id'],
        'payments'            => ['user_id'],
        'audit_logs'          => ['user_id'],
        'projects'            => ['user_id', 'service_id'],
        'project_data'        => ['project_id'],
        'kyc_submissions'     => ['user_id'],
        'organization_user'   => ['organization_id', 'user_id'],
        'permission_user'     => ['permission_id', 'user_id'],
        'field_tasks'         => ['organization_id', 'project_id', 'assigned_user_id'],
        'messages'            => ['sender_id', 'recipient_id'],
        'invoices'            => ['user_id', 'subscription_id', 'order_id'],
        'users'               => ['active_project_id'],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                foreach ($columns as $column) {
                    if (!Schema::hasColumn($table, $column)) {
                        continue;
                    }
                    if (!$this->indexExists($table, $column)) {
                        $blueprint->index($column);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
                foreach ($columns as $column) {
                    if (Schema::hasColumn($table, $column) && $this->indexExists($table, $column)) {
                        $blueprint->dropIndex([$column]);
                    }
                }
            });
        }
    }

    private function indexExists(string $table, string $column): bool
    {
        return collect(DB::select("SHOW INDEX FROM `{$table}` WHERE Column_name = ?", [$column]))->isNotEmpty();
    }
};
