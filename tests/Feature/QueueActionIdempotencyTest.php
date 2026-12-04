<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\QueueActionRequest;
use App\QueueStatus;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

/** Aksi antrean yang diulang dengan Idempotency-Key sama hanya diterapkan sekali. */
class QueueActionIdempotencyTest extends TestCase
{
    use BuildsEdgeQueueContext;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_repeated_check_in_with_same_key_is_applied_once(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $headers = ['Idempotency-Key' => 'checkin-0f3a9c1d-retry'];

        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue), [], $headers)
            ->assertOk()
            ->assertHeaderMissing('Idempotency-Replayed');

        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue), [], $headers)
            ->assertOk()
            ->assertHeader('Idempotency-Replayed', 'true')
            ->assertJsonPath('message', "Antrean {$queue->display_number} sudah check-in.");

        $this->assertSame(QueueStatus::Waiting, $queue->refresh()->status);
        $this->assertSame(1, QueueActionRequest::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'queue.status_changed')->where('entity_id', $queue->id)->count());
    }

    public function test_retry_of_call_after_success_does_not_return_stale_status_error(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();

        $headers = ['Idempotency-Key' => 'call-7d2e4b8a-retry'];
        $this->actingAs($receptionist)->postJson(route('queues.call', $queue), [], $headers)->assertOk();

        // Tanpa idempotency, panggilan kedua akan ditolak 422 karena status sudah CALLED.
        $this->actingAs($receptionist)->postJson(route('queues.call', $queue), [], $headers)
            ->assertOk()
            ->assertHeader('Idempotency-Replayed', 'true');

        $this->assertSame(QueueStatus::Called, $queue->refresh()->status);
    }

    public function test_same_key_for_different_action_is_rejected(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $headers = ['Idempotency-Key' => 'shared-key-123456'];

        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue), [], $headers)->assertOk();

        $this->actingAs($receptionist)->postJson(route('queues.call', $queue), [], $headers)
            ->assertStatus(409);

        $this->assertSame(QueueStatus::Waiting, $queue->refresh()->status);
    }

    public function test_request_without_key_keeps_existing_validation(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();

        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertStatus(422);

        $this->assertSame(0, QueueActionRequest::query()->count());
    }

    public function test_keys_are_scoped_per_clinic(): void
    {
        ['receptionist' => $receptionistA, 'queues' => [$queueA]] = $this->edgeQueueContext();
        ['receptionist' => $receptionistB, 'queues' => [$queueB]] = $this->edgeQueueContext();
        $headers = ['Idempotency-Key' => 'same-key-two-clinics'];

        $this->actingAs($receptionistA)->postJson(route('queues.check-in', $queueA), [], $headers)->assertOk();
        $this->actingAs($receptionistB)->postJson(route('queues.check-in', $queueB), [], $headers)
            ->assertOk()
            ->assertHeaderMissing('Idempotency-Replayed');

        $this->assertSame(QueueStatus::Waiting, $queueB->refresh()->status);
    }
}
