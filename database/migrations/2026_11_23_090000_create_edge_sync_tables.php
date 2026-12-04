<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cloud: daftar Edge Node yang boleh mengirim sinkronisasi.
        Schema::create('edge_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('node_key', 64)->unique();
            $table->text('secret');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        // Edge + cloud: idempotency aksi antrean saat request diulang.
        Schema::create('queue_action_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('queue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('idempotency_key', 100);
            $table->string('action', 30);
            $table->string('response_message');
            $table->timestamps();
            $table->unique(['clinic_id', 'idempotency_key']);
        });

        // Edge: outbox transaksi yang menunggu dikirim ke cloud.
        Schema::create('edge_sync_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('idempotency_key')->unique();
            $table->string('entity_type', 30);
            $table->unsignedBigInteger('entity_id');
            $table->string('action', 30);
            $table->json('payload')->nullable();
            $table->string('base_status', 30);
            $table->string('target_status', 30);
            $table->string('status', 20)->default('PENDING');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->string('cloud_status', 30)->nullable();
            $table->timestamp('available_at')->nullable();
            $table->timestamp('sending_started_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->string('resolution', 20)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['clinic_id', 'status']);
        });

        // Cloud: tanda terima tiap operasi supaya kiriman ulang tidak diterapkan dua kali.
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
    }

    public function down(): void
    {
        Schema::dropIfExists('edge_sync_receipts');
        Schema::dropIfExists('edge_sync_operations');
        Schema::dropIfExists('queue_action_requests');
        Schema::dropIfExists('edge_nodes');
    }
};
