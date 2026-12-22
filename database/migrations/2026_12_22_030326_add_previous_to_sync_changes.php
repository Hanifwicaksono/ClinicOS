<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fase 2: an Edge Node sends rows instead of queue actions. Each logged update keeps the values its columns
     * had before, so the cloud can tell a concurrent change from a stale one. Row pushes are idempotent by
     * state, so the per-action receipts of the old pipeline are no longer needed, and the operations table
     * becomes the node's list of rows the cloud flagged.
     */
    public function up(): void
    {
        Schema::table('sync_changes', function (Blueprint $table) {
            $table->json('previous')->nullable()->after('operation');
        });

        Schema::dropIfExists('edge_sync_receipts');

        // Rows now note conflicts of any table, not only queue status steps.
        Schema::table('edge_sync_operations', function (Blueprint $table) {
            $table->string('base_status', 30)->nullable()->change();
            $table->string('target_status', 30)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('edge_sync_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edge_node_id')->constrained()->cascadeOnDelete();
            $table->uuid('idempotency_key')->unique();
            $table->string('action', 30);
            $table->unsignedBigInteger('entity_id');
            $table->string('outcome', 20);
            $table->json('response');
            $table->timestamps();
        });

        Schema::table('sync_changes', function (Blueprint $table) {
            $table->dropColumn('previous');
        });
    }
};
