<?php

namespace App\Services\Edge;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which tables travel between the cloud and Edge Nodes. Every table in the database is listed in exactly one
 * of TABLES, PIVOTS and LOCAL; a test fails when a new table is missing, so nothing is left out of sync silently.
 */
class SyncRegistry
{
    public const OWNER_CLOUD = 'cloud';

    public const OWNER_BRANCH = 'branch';

    public const OWNER_SHARED = 'shared';

    public const OWNER_APPEND = 'append';

    /**
     * Tables synced row by row through their uuid, with the side allowed to write them.
     *
     * @var array<string, string>
     */
    public const TABLES = [
        'clinics' => self::OWNER_CLOUD,
        'clinic_settings' => self::OWNER_CLOUD,
        'clinic_branches' => self::OWNER_CLOUD,
        'users' => self::OWNER_CLOUD,
        'doctors' => self::OWNER_CLOUD,
        'doctor_schedules' => self::OWNER_CLOUD,
        'doctor_absences' => self::OWNER_CLOUD,
        'services' => self::OWNER_CLOUD,
        'subscription_plans' => self::OWNER_CLOUD,
        'subscription_prices' => self::OWNER_CLOUD,
        'addon_prices' => self::OWNER_CLOUD,
        'subscriptions' => self::OWNER_CLOUD,
        'subscription_periods' => self::OWNER_CLOUD,
        'addon_periods' => self::OWNER_CLOUD,

        'patients' => self::OWNER_SHARED,
        'patient_allergies' => self::OWNER_SHARED,

        'appointments' => self::OWNER_BRANCH,
        'appointment_replacements' => self::OWNER_BRANCH,
        'queues' => self::OWNER_BRANCH,
        'visits' => self::OWNER_BRANCH,
        'visit_workflow_events' => self::OWNER_BRANCH,
        'visit_continuations' => self::OWNER_BRANCH,
        'visit_resume_reservations' => self::OWNER_BRANCH,
        'medical_records' => self::OWNER_BRANCH,
        'medical_record_revisions' => self::OWNER_BRANCH,
        'vital_signs' => self::OWNER_BRANCH,
        'diagnoses' => self::OWNER_BRANCH,
        'treatments' => self::OWNER_BRANCH,
        'prescriptions' => self::OWNER_BRANCH,
        'prescription_items' => self::OWNER_BRANCH,
        'issued_prescriptions' => self::OWNER_BRANCH,
        'follow_ups' => self::OWNER_BRANCH,
        'follow_up_events' => self::OWNER_BRANCH,
        'case_lead_assignments' => self::OWNER_BRANCH,
        'interruption_tasks' => self::OWNER_BRANCH,
        'doctor_absence_contacts' => self::OWNER_BRANCH,
        'patient_bills' => self::OWNER_BRANCH,
        'patient_bill_entries' => self::OWNER_BRANCH,
        'patient_bill_clinical_reviews' => self::OWNER_BRANCH,
        'patient_bill_requests' => self::OWNER_BRANCH,
        'patient_bill_tasks' => self::OWNER_BRANCH,
        'patient_billing_documents' => self::OWNER_BRANCH,
        'patient_transactions' => self::OWNER_BRANCH,
        // Cash closing chains every branch of a clinic, so it is done on the cloud once branch data has arrived.
        'patient_cash_closings' => self::OWNER_CLOUD,

        'audit_logs' => self::OWNER_APPEND,
    ];

    /**
     * Platform-wide tables without a clinic, sent to every node in full. Seeders may already have created the
     * same rows on a node under other uuids, so the node matches them by these natural keys first.
     *
     * @var array<string, list<string>>
     */
    public const GLOBAL = [
        'subscription_plans' => ['code'],
        'subscription_prices' => ['subscription_plan_id', 'duration_months'],
        'addon_prices' => ['code'],
    ];

    /**
     * Tables without clinic_id reach their clinic through this column and parent table.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const CLINIC_PATH = [
        'doctor_schedules' => ['doctor_id', 'doctors'],
        'doctor_absence_contacts' => ['doctor_absence_id', 'doctor_absences'],
        'patient_allergies' => ['patient_id', 'patients'],
        'medical_records' => ['visit_id', 'visits'],
        'medical_record_revisions' => ['medical_record_id', 'medical_records'],
        'vital_signs' => ['medical_record_id', 'medical_records'],
        'diagnoses' => ['medical_record_id', 'medical_records'],
        'treatments' => ['medical_record_id', 'medical_records'],
        'prescriptions' => ['medical_record_id', 'medical_records'],
        'prescription_items' => ['prescription_id', 'prescriptions'],
    ];

    /**
     * Link tables without a uuid. Each travels with its parent row as the full set of rows it links to, so the
     * code that changes a link must call markSyncChanged() on the parent. Roles and permissions are matched by name.
     *
     * @var array<string, array{parent: string, parent_column: string, other: string, other_column: string, morph?: string}>
     */
    public const PIVOTS = [
        'clinic_branch_service' => ['parent' => 'services', 'parent_column' => 'service_id', 'other' => 'clinic_branches', 'other_column' => 'clinic_branch_id'],
        'clinic_branch_user' => ['parent' => 'users', 'parent_column' => 'user_id', 'other' => 'clinic_branches', 'other_column' => 'clinic_branch_id'],
        'doctor_service' => ['parent' => 'doctors', 'parent_column' => 'doctor_id', 'other' => 'services', 'other_column' => 'service_id'],
        'follow_up_bookings' => ['parent' => 'follow_ups', 'parent_column' => 'follow_up_id', 'other' => 'appointments', 'other_column' => 'appointment_id'],
        'patient_bill_appointments' => ['parent' => 'patient_bills', 'parent_column' => 'patient_bill_id', 'other' => 'appointments', 'other_column' => 'appointment_id'],
        'model_has_roles' => ['parent' => 'users', 'parent_column' => 'model_id', 'other' => 'roles', 'other_column' => 'role_id', 'morph' => 'App\\Models\\User'],
        'model_has_permissions' => ['parent' => 'users', 'parent_column' => 'model_id', 'other' => 'permissions', 'other_column' => 'permission_id', 'morph' => 'App\\Models\\User'],
    ];

    /**
     * Tables seeded identically on every database; rows are matched by name instead of uuid.
     *
     * @var list<string>
     */
    public const BY_NAME = ['roles', 'permissions'];

    /**
     * Columns that describe state of the database they live in and never travel.
     *
     * @var array<string, list<string>>
     */
    public const LOCAL_COLUMNS = [
        'users' => ['realtime_auth_version', 'remember_token'],
    ];

    /**
     * Tables that stay in the database that wrote them: framework plumbing, cloud-only features, per-node
     * counters and sync bookkeeping.
     *
     * @var list<string>
     */
    public const LOCAL = [
        'ai_clinical_drafts', 'ai_review_logs',
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'migrations', 'password_reset_tokens', 'sessions',
        'care_notification_deliveries', 'patient_reminder_deliveries', 'notifications', 'clinic_report_exports',
        'payments', 'payment_events', 'payment_items', 'subscription_reminders',
        'permissions', 'roles', 'role_has_permissions',
        'realtime_revocations', 'realtime_session_grants',
        'voice_sessions', 'voice_segments', 'voice_transcripts',
        'queue_action_requests', 'queue_number_counters', 'document_number_counters',
        'edge_nodes', 'edge_activation_codes', 'edge_sync_operations', 'sync_changes', 'edge_sync_state', 'edge_deferred_refs', 'edge_file_uploads',
    ];

    /**
     * Tables the cloud sends to Edge Nodes. Append-only logs only travel up.
     *
     * @return list<string>
     */
    public static function pulledTables(): array
    {
        return array_keys(array_filter(self::TABLES, fn (string $owner): bool => $owner !== self::OWNER_APPEND));
    }

    /**
     * The clinic a row belongs to, or null for platform-wide rows.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function clinicIdFor(string $table, array $attributes, ?string $connection = null): ?int
    {
        if ($table === 'clinics') {
            return isset($attributes['id']) ? (int) $attributes['id'] : null;
        }

        if (array_key_exists('clinic_id', $attributes)) {
            return $attributes['clinic_id'] === null ? null : (int) $attributes['clinic_id'];
        }

        if (! isset(self::CLINIC_PATH[$table]) || ! isset($attributes[self::CLINIC_PATH[$table][0]])) {
            return null;
        }

        [$column, $parent] = self::CLINIC_PATH[$table];
        $parentRow = DB::connection($connection)->table($parent)->where('id', $attributes[$column])->first();

        return $parentRow === null ? null : self::clinicIdFor($parent, (array) $parentRow, $connection);
    }

    /**
     * The rows of a table that belong to one clinic; platform-wide tables return every row.
     */
    public static function scopeQuery(string $table, int $clinicId): Builder
    {
        $query = DB::table($table);

        return match (true) {
            $table === 'clinics' => $query->where('id', $clinicId),
            isset(self::GLOBAL[$table]) => $query,
            isset(self::CLINIC_PATH[$table]) => $query->whereIn(self::CLINIC_PATH[$table][0], self::scopeQuery(self::CLINIC_PATH[$table][1], $clinicId)->select('id')),
            default => $query->where('clinic_id', $clinicId),
        };
    }

    /**
     * Foreign keys of a synced table: column => referenced table.
     *
     * @return array<string, string>
     */
    public static function foreignKeys(string $table): array
    {
        static $cache = [];

        return $cache[$table] ??= collect(Schema::getForeignKeys($table))
            ->mapWithKeys(fn (array $foreignKey): array => [$foreignKey['columns'][0] => $foreignKey['foreign_table']])
            ->all();
    }

    /**
     * Columns that travel: everything except the local id, generated columns and LOCAL_COLUMNS.
     *
     * @return array<string, bool> column => nullable
     */
    public static function columns(string $table): array
    {
        static $cache = [];

        return $cache[$table] ??= collect(Schema::getColumns($table))
            ->reject(fn (array $column): bool => $column['name'] === 'id' || ($column['generation'] ?? null) !== null || in_array($column['name'], self::LOCAL_COLUMNS[$table] ?? [], true))
            ->mapWithKeys(fn (array $column): array => [$column['name'] => (bool) $column['nullable']])
            ->all();
    }

    /**
     * Synced tables ordered so every table comes after the tables its required links and pivots point to.
     * Optional links may point forward; those are filled in later through edge_deferred_refs.
     *
     * @return list<string>
     */
    public static function applyOrder(): array
    {
        static $order = null;

        if ($order !== null) {
            return $order;
        }

        $tables = array_keys(self::TABLES);
        $dependsOn = [];

        foreach ($tables as $table) {
            $columns = self::columns($table);
            $dependsOn[$table] = collect(self::foreignKeys($table))
                ->filter(fn (string $target, string $column): bool => $target !== $table && in_array($target, $tables, true) && ($columns[$column] ?? true) === false)
                ->values()->all();
        }

        foreach (self::PIVOTS as $pivot) {
            if (in_array($pivot['other'], $tables, true)) {
                $dependsOn[$pivot['parent']][] = $pivot['other'];
            }
        }

        $order = [];
        $visit = function (string $table, array $path) use (&$visit, &$order, $dependsOn): void {
            if (in_array($table, $order, true)) {
                return;
            }

            if (in_array($table, $path, true)) {
                throw new \LogicException('Siklus relasi wajib antar tabel sinkron: '.implode(' -> ', [...$path, $table]));
            }

            foreach ($dependsOn[$table] as $parent) {
                $visit($parent, [...$path, $table]);
            }

            $order[] = $table;
        };

        foreach ($tables as $table) {
            $visit($table, []);
        }

        return $order;
    }
}
