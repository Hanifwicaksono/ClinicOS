<?php

namespace Tests\Feature;

use App\Models\EdgeSyncOperation;
use App\QueueStatus;
use App\Services\Edge\EdgeConnectionState;
use App\Services\Edge\PendingSyncCounter;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

/** Halaman Sinkronisasi Edge, komponen Blade, penghitung pending, dan recovery konflik. */
class EdgeSyncPageTest extends TestCase
{
    use BuildsEdgeQueueContext;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->enableEdgeMode();
    }

    public function test_pending_counter_reports_pending_conflict_and_stale(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => $queues] = $this->edgeQueueContext(3);

        foreach ($queues as $queue) {
            $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        }

        $operations = EdgeSyncOperation::query()->orderBy('id')->get();
        $operations[0]->update(['status' => EdgeSyncOperation::CONFLICT, 'cloud_status' => 'CANCELLED']);
        $operations[1]->forceFill(['created_at' => now()->subMinutes(10)])->save();

        $summary = app(PendingSyncCounter::class)->forClinic($clinic->id);

        $this->assertSame(2, $summary['pending']);
        $this->assertSame(1, $summary['conflict']);
        $this->assertTrue($summary['is_stale']);
        $this->assertTrue($summary['needs_attention']);
    }

    public function test_status_endpoint_reports_edge_mode_and_wan(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        app(EdgeConnectionState::class)->markWan(false);

        $this->actingAs($receptionist)->getJson(route('edge.status'))
            ->assertOk()
            ->assertJsonPath('mode', 'edge')
            ->assertJsonPath('wan_online', false)
            ->assertJsonPath('pending', 1)
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_sync_page_renders_indicator_history_and_conflict_card(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        EdgeSyncOperation::query()->sole()->update(['status' => EdgeSyncOperation::CONFLICT, 'cloud_status' => 'CANCELLED', 'last_error' => 'Di cloud antrean sudah dibatalkan.']);
        app(EdgeConnectionState::class)->markWan(false);

        $this->actingAs($receptionist)->get(route('edge.sync.index'))
            ->assertOk()
            ->assertSee('Edge LAN · WAN terputus')
            ->assertSee('data-edge-sync-history', false)
            ->assertSee('data-edge-conflict-card', false)
            ->assertSee($queue->display_number)
            ->assertSee('Pakai data cloud')
            ->assertSee('Kirim ulang dari Edge');
    }

    public function test_queue_page_shows_connection_indicator_and_pending_badge(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();

        $this->actingAs($receptionist)->get(route('receptionist.queues.index'))
            ->assertOk()
            ->assertSee('data-edge-indicator', false)
            ->assertSee('data-edge-status-url', false)
            ->assertSee('data-edge-pending-count>1</span> menunggu sinkron', false);
    }

    public function test_resolving_conflict_with_cloud_data_updates_local_queue(): void
    {
        ['admin' => $admin, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        $operation = EdgeSyncOperation::query()->sole();
        $operation->update(['status' => EdgeSyncOperation::CONFLICT, 'cloud_status' => 'CANCELLED']);

        $this->actingAs($admin)->post(route('edge.operations.resolve', $operation), ['choice' => 'cloud'])->assertRedirect();

        $this->assertSame(QueueStatus::Cancelled, $queue->refresh()->status);
        $this->assertSame(EdgeSyncOperation::RESOLVED, $operation->refresh()->status);
        $this->assertSame('cloud', $operation->resolution);
    }

    public function test_resolving_conflict_with_retry_requeues_operation(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        $operation = EdgeSyncOperation::query()->sole();
        $operation->update(['status' => EdgeSyncOperation::CONFLICT, 'cloud_status' => 'BOOKED', 'attempts' => 3]);

        $this->actingAs($receptionist)->post(route('edge.operations.resolve', $operation), ['choice' => 'retry'])->assertRedirect();

        $operation->refresh();
        $this->assertSame(EdgeSyncOperation::PENDING, $operation->status);
        $this->assertSame(0, $operation->attempts);
        $this->assertSame('BOOKED', $operation->base_status);
    }

    public function test_staff_cannot_resolve_other_clinic_operation(): void
    {
        ['receptionist' => $receptionistA, 'queues' => [$queueA]] = $this->edgeQueueContext();
        ['receptionist' => $receptionistB] = $this->edgeQueueContext();
        $this->actingAs($receptionistA)->postJson(route('queues.check-in', $queueA))->assertOk();
        $operation = EdgeSyncOperation::query()->sole();
        $operation->update(['status' => EdgeSyncOperation::CONFLICT, 'cloud_status' => 'CANCELLED']);

        $this->actingAs($receptionistB)->post(route('edge.operations.resolve', $operation), ['choice' => 'cloud'])->assertNotFound();

        $this->assertSame(EdgeSyncOperation::CONFLICT, $operation->refresh()->status);
    }
}
