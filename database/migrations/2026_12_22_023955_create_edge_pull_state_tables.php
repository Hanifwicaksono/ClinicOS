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
        // Edge Node bookkeeping: pull cursor, snapshot progress and the last subscription verdict from the cloud.
        Schema::create('edge_sync_state', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        // Optional links whose target row has not reached this Edge Node yet; filled in once it arrives.
        Schema::create('edge_deferred_refs', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 64);
            $table->uuid('row_uuid');
            $table->string('column_name', 64);
            $table->string('ref_table', 64);
            $table->uuid('ref_uuid');

            $table->unique(['table_name', 'row_uuid', 'column_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('edge_deferred_refs');
        Schema::dropIfExists('edge_sync_state');
    }
};
