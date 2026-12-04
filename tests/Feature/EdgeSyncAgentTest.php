<?php

namespace Tests\Feature;

use App\Models\EdgeSyncOperation;
use App\QueueStatus;
use App\Services\Edge\EdgeSignature;
use App\Services\Edge\EdgeSyncAgent;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

/** Sync Agent: backlog transaksi Edge dikirim idempotent dan tahan WAN putus. */
class EdgeSyncAgentTest extends TestCase
{
    use BuildsEdgeQueueContext;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->enableEdgeMode();
    }

    public function test_queue_action_in_edge_mode_is_recorded_in_outbox(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();

        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();

        $operation = EdgeSyncOperation::query()->sole();
        $this->assertSame('check-in', $operation->action);
        $this->assertSame(QueueStatus::Booked->value, $operation->base_status);
        $this->assertSame(QueueStatus::Waiting->value, $operation->target_status);
        $this->assertSame(EdgeSyncOperation::PENDING, $operation->status);
        $this->assertSame($receptionist->id, $operation->user_id);
    }

    public function test_agent_sends_signed_batch_and_marks_operations_synced(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        $operation = EdgeSyncOperation::query()->sole();

        Http::fake(['cloud.clinicos.test/edge-sync/push' => Http::response(['results' => [[
            'idempotency_key' => $operation->idempotency_key, 'outcome' => 'applied', 'cloud_status' => 'WAITING', 'message' => 'Diterapkan di cloud.',
        ]]])]);

        $stats = app(EdgeSyncAgent::class)->run();

        $this->assertSame(1, $stats['synced']);
        $this->assertTrue($stats['wan']);
        $this->assertSame(EdgeSyncOperation::SYNCED, $operation->refresh()->status);
        $this->assertNotNull($operation->synced_at);

        Http::assertSent(function (Request $request) use ($operation): bool {
            return $request->hasHeader('X-Edge-Node', 'edge_test_node')
                && EdgeSignature::verify('rahasia-edge-test', (int) $request->header('X-Edge-Timestamp')[0], $request->body(), $request->header('X-Edge-Signature')[0], now()->getTimestamp(), 300)
                && $request['operations'][0]['idempotency_key'] === $operation->idempotency_key;
        });
    }

    public function test_wan_down_keeps_transactions_pending_with_backoff(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();

        Http::fake(fn () => throw new ConnectionException('Could not resolve host'));

        $stats = app(EdgeSyncAgent::class)->run();

        $operation = EdgeSyncOperation::query()->sole();
        $this->assertFalse($stats['wan']);
        $this->assertSame(EdgeSyncOperation::PENDING, $operation->status);
        $this->assertSame(1, $operation->attempts);
        $this->assertTrue($operation->available_at->isFuture());
        $this->assertStringContainsString('WAN tidak tersedia', $operation->last_error);

        // Layanan lokal tetap berjalan walau WAN putus.
        $this->assertSame(QueueStatus::Waiting, $queue->refresh()->status);
    }

    public function test_duplicate_response_from_cloud_is_treated_as_synced(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        $operation = EdgeSyncOperation::query()->sole();

        Http::fake(['*' => Http::response(['results' => [[
            'idempotency_key' => $operation->idempotency_key, 'outcome' => 'duplicate', 'cloud_status' => 'WAITING',
        ]]])]);

        app(EdgeSyncAgent::class)->run();

        $this->assertSame(EdgeSyncOperation::SYNCED, $operation->refresh()->status);
    }

    public function test_stuck_sending_operations_are_recovered(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        $operation = EdgeSyncOperation::query()->sole();
        $operation->update(['status' => EdgeSyncOperation::SENDING, 'sending_started_at' => now()->subMinutes(10)]);

        $recovered = app(EdgeSyncAgent::class)->recoverStuckOperations();

        $this->assertSame(1, $recovered);
        $this->assertSame(EdgeSyncOperation::PENDING, $operation->refresh()->status);
    }

    public function test_operation_fails_after_max_attempts(): void
    {
        config(['edge.max_attempts' => 2]);
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        $operation = EdgeSyncOperation::query()->sole();
        $operation->update(['attempts' => 1]);

        Http::fake(['*' => Http::response(['message' => 'Server error'], 500)]);
        app(EdgeSyncAgent::class)->run();

        $this->assertSame(EdgeSyncOperation::FAILED, $operation->refresh()->status);
        $this->assertSame(2, $operation->attempts);
    }
}
