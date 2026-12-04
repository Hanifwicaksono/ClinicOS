<?php

namespace Tests\Feature;

use App\Models\EdgeSyncReceipt;
use App\Models\Queue;
use App\QueueStatus;
use App\Services\Edge\EdgeSignature;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

/** Cloud menerima sinkronisasi Edge: idempotent, conflict, dan keamanan. */
class EdgeSyncReceiverTest extends TestCase
{
    use BuildsEdgeQueueContext;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_cloud_applies_edge_operation(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerEdgeNode($clinic);

        $this->push([$this->operation($queue, $receptionist->id, 'check-in', 'BOOKED', 'WAITING')])
            ->assertOk()
            ->assertJsonPath('results.0.outcome', 'applied')
            ->assertJsonPath('results.0.cloud_status', 'WAITING');

        $this->assertSame(QueueStatus::Waiting, $queue->refresh()->status);
    }

    public function test_resent_operation_is_not_applied_twice(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerEdgeNode($clinic);
        $operation = $this->operation($queue, $receptionist->id, 'check-in', 'BOOKED', 'WAITING');

        $this->push([$operation])->assertJsonPath('results.0.outcome', 'applied');
        $this->push([$operation])->assertJsonPath('results.0.outcome', 'duplicate');

        $this->assertSame(1, EdgeSyncReceipt::query()->count());
    }

    public function test_conflict_when_cloud_status_changed(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerEdgeNode($clinic);
        $queue->update(['status' => QueueStatus::Cancelled]);

        $this->push([$this->operation($queue, $receptionist->id, 'check-in', 'BOOKED', 'WAITING')])
            ->assertOk()
            ->assertJsonPath('results.0.outcome', 'conflict')
            ->assertJsonPath('results.0.cloud_status', 'CANCELLED');

        $this->assertSame(QueueStatus::Cancelled, $queue->refresh()->status);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerEdgeNode($clinic);

        $this->push([$this->operation($queue, $receptionist->id, 'check-in', 'BOOKED', 'WAITING')], secret: 'secret-palsu')
            ->assertStatus(401);

        $this->assertSame(QueueStatus::Booked, $queue->refresh()->status);
    }

    public function test_replayed_old_request_is_rejected(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerEdgeNode($clinic);

        $this->push([$this->operation($queue, $receptionist->id, 'check-in', 'BOOKED', 'WAITING')], timestamp: now()->subMinutes(10)->getTimestamp())
            ->assertStatus(401);
    }

    public function test_inactive_node_is_rejected(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerEdgeNode($clinic)->update(['is_active' => false]);

        $this->push([$this->operation($queue, $receptionist->id, 'check-in', 'BOOKED', 'WAITING')])
            ->assertStatus(401);
    }

    public function test_edge_node_cannot_touch_other_clinic_queue(): void
    {
        ['clinic' => $clinicA] = $this->edgeQueueContext();
        ['receptionist' => $receptionistB, 'queues' => [$queueB]] = $this->edgeQueueContext();
        $this->registerEdgeNode($clinicA);

        $this->push([$this->operation($queueB, $receptionistB->id, 'check-in', 'BOOKED', 'WAITING')])
            ->assertOk()
            ->assertJsonPath('results.0.outcome', 'rejected');

        $this->assertSame(QueueStatus::Booked, $queueB->refresh()->status);
    }

    private function operation(Queue $queue, int $userId, string $action, string $base, string $target): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(),
            'entity_type' => 'queue',
            'entity_id' => $queue->id,
            'action' => $action,
            'base_status' => $base,
            'target_status' => $target,
            'user_id' => $userId,
            'payload' => null,
        ];
    }

    private function push(array $operations, string $secret = 'rahasia-edge-test', ?int $timestamp = null): TestResponse
    {
        $timestamp ??= now()->getTimestamp();
        $body = json_encode(['operations' => $operations]);

        return $this->call('POST', route('edge.push'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_EDGE_NODE' => 'edge_test_node',
            'HTTP_X_EDGE_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_EDGE_SIGNATURE' => EdgeSignature::sign($secret, $timestamp, $body),
        ], $body);
    }
}
