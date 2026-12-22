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
        // Every write to a synced row, in commit order; the id is the cursor Edge Nodes and the cloud read from.
        Schema::create('sync_changes', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 64);
            $table->uuid('row_uuid');
            $table->unsignedBigInteger('clinic_id')->nullable();
            $table->string('operation', 10);
            $table->timestamp('created_at')->nullable();

            $table->index(['clinic_id', 'id']);
            $table->index(['table_name', 'row_uuid']);
        });

        // Counters for numbers made on an Edge Node (RM-0001-C2-000001), one series per clinic, branch code and kind.
        Schema::create('document_number_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('series', 10);
            $table->string('kind', 20);
            $table->unsignedBigInteger('last_number')->default(0);

            $table->unique(['clinic_id', 'series', 'kind']);
        });

        // Bookings the cloud takes for a branch that runs an Edge Node get their own queue series so they never share a number with walk-ins.
        Schema::table('queues', function (Blueprint $table) {
            $table->string('number_series', 10)->default('')->after('queue_number');
            $table->unique(['clinic_id', 'doctor_id', 'doctor_schedule_id', 'queue_date', 'queue_number', 'number_series'], 'queue_scope_series_number_unique');
        });

        Schema::table('queues', function (Blueprint $table) {
            $table->dropUnique('queue_scope_number_unique');
        });

        Schema::table('queue_number_counters', function (Blueprint $table) {
            $table->string('number_series', 10)->default('')->after('queue_date');
            $table->unique(['clinic_id', 'doctor_id', 'doctor_schedule_id', 'queue_date', 'number_series'], 'queue_number_counter_series_unique');
        });

        Schema::table('queue_number_counters', function (Blueprint $table) {
            $table->dropUnique('queue_number_counter_scope_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('queue_number_counters', function (Blueprint $table) {
            $table->unique(['clinic_id', 'doctor_id', 'doctor_schedule_id', 'queue_date'], 'queue_number_counter_scope_unique');
        });

        Schema::table('queue_number_counters', function (Blueprint $table) {
            $table->dropUnique('queue_number_counter_series_unique');
            $table->dropColumn('number_series');
        });

        Schema::table('queues', function (Blueprint $table) {
            $table->unique(['clinic_id', 'doctor_id', 'doctor_schedule_id', 'queue_date', 'queue_number'], 'queue_scope_number_unique');
        });

        Schema::table('queues', function (Blueprint $table) {
            $table->dropUnique('queue_scope_series_number_unique');
            $table->dropColumn('number_series');
        });

        Schema::dropIfExists('document_number_counters');
        Schema::dropIfExists('sync_changes');
    }
};
