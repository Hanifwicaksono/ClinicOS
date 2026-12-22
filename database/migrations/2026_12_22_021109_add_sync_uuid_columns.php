<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Tables synced row by row between cloud and Edge Nodes. Kept literal here so later registry changes do not rewrite history.
     *
     * @var list<string>
     */
    private array $tables = [
        'clinics', 'clinic_settings', 'clinic_branches', 'users', 'doctors', 'doctor_schedules', 'doctor_absences', 'services',
        'patients', 'patient_allergies',
        'appointments', 'appointment_replacements', 'queues', 'visits', 'visit_workflow_events', 'visit_continuations', 'visit_resume_reservations',
        'medical_records', 'medical_record_revisions', 'vital_signs', 'diagnoses', 'treatments', 'prescriptions', 'prescription_items', 'issued_prescriptions',
        'follow_ups', 'follow_up_events', 'case_lead_assignments', 'interruption_tasks', 'doctor_absence_contacts',
        'patient_bills', 'patient_bill_entries', 'patient_bill_clinical_reviews', 'patient_bill_requests', 'patient_bill_tasks',
        'patient_billing_documents', 'patient_transactions', 'patient_cash_closings',
        'audit_logs',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->uuid('uuid')->nullable()->after('id');
            });

            DB::table($tableName)->whereNull('uuid')->select('id')->chunkById(500, function ($rows) use ($tableName): void {
                foreach ($rows as $row) {
                    DB::table($tableName)->where('id', $row->id)->update(['uuid' => (string) Str::uuid7()]);
                }
            });

            Schema::table($tableName, function (Blueprint $table) {
                // SQLite rebuilds the table on change() and drops the WHERE of partial indexes, so it keeps the column nullable.
                if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                    $table->uuid('uuid')->nullable(false)->change();
                }
                $table->unique('uuid');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['uuid']);
                $table->dropColumn('uuid');
            });
        }
    }
};
