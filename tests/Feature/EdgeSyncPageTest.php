<?php

namespace Tests\Feature;

use App\Models\EdgeSyncOperation;
use App\Models\Queue;
use App\Services\Edge\EdgeConnectionState;
use App\Services\Edge\EdgeState;
use App\Services\Edge\PendingSyncCounter;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

/** Halaman Sinkronisasi Edge, komponen Blade, penghitung data belum terkirim, dan catatan konflik. */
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

    public function test_pending_counter_reports_unsent_rows_conflicts_and_stale(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => $queues] = $this->edgeQueueContext(3);
        $this->markEverythingSent();
        $this->assertSame(0, app(PendingSyncCounter::class)->forClinic($clinic->id)['pending']);

        foreach ($queues as $queue) {
            $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        }

        $this->flagConflict($queues[0]);
        DB::table('sync_changes')->update(['created_at' => now()->subMinutes(10)]);
        $summary = app(PendingSyncCounter::class)->forClinic($clinic->id);

        $this->assertGreaterThanOrEqual(3, $summary['pending']);
        $this->assertSame(1, $summary['conflict']);
        $this->assertTrue($summary['is_stale']);
        $this->assertTrue($summary['needs_attention']);
    }

    public function test_status_endpoint_reports_edge_mode_and_wan(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->markEverythingSent();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();
        app(EdgeConnectionState::class)->markWan(false);

        $response = $this->actingAs($receptionist)->getJson(route('edge.status'))
            ->assertOk()
            ->assertJsonPath('mode', 'edge')
            ->assertJsonPath('wan_online', false)
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertGreaterThan(0, $response->json('pending'));
    }

    public function test_sync_page_renders_indicator_history_and_conflict_card(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->flagConflict($queue);
        app(EdgeConnectionState::class)->markWan(false);

        $this->actingAs($receptionist)->get(route('edge.sync.index'))
            ->assertOk()
            ->assertSee('Edge LAN · WAN terputus')
            ->assertSee('data-edge-sync-history', false)
            ->assertSee('data-edge-conflict-card', false)
            ->assertSee('Antrean '.$queue->display_number)
            ->assertSee('Di cloud statusnya sudah CANCELLED')
            ->assertSee('Tandai sudah dicek')
            ->assertSee('data-edge-health="yellow"', false)
            ->assertSee('Internet terputus.');
    }

    public function test_failed_backup_turns_the_status_light_red(): void
    {
        ['receptionist' => $receptionist] = $this->edgeQueueContext();
        config(['edge.mysqldump' => 'mysqldump-yang-tidak-ada']);

        $this->artisan('edge:backup')->assertFailed();

        $this->actingAs($receptionist)->get(route('edge.sync.index'))
            ->assertSee('data-edge-health="red"', false)
            ->assertSee('Perlu teknisi')
            ->assertSee('Cadangan malam gagal');
    }

    public function test_queue_page_shows_connection_indicator_and_pending_badge(): void
    {
        ['receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->markEverythingSent();
        $this->actingAs($receptionist)->postJson(route('queues.check-in', $queue))->assertOk();

        $this->actingAs($receptionist)->get(route('receptionist.queues.index'))
            ->assertOk()
            ->assertSee('data-edge-indicator', false)
            ->assertSee('data-edge-status-url', false)
            ->assertSee('menunggu sinkron');
    }

    public function test_marking_a_flagged_row_checked_clears_the_notice(): void
    {
        ['admin' => $admin, 'queues' => [$queue]] = $this->edgeQueueContext();
        $operation = $this->flagConflict($queue);

        $this->actingAs($admin)->post(route('edge.operations.resolve', $operation))->assertRedirect();

        $this->assertSame(EdgeSyncOperation::RESOLVED, $operation->refresh()->status);
        $this->assertSame($admin->id, $operation->resolved_by);
    }

    public function test_staff_cannot_resolve_other_clinic_operation(): void
    {
        ['queues' => [$queueA]] = $this->edgeQueueContext();
        ['receptionist' => $receptionistB] = $this->edgeQueueContext();
        $operation = $this->flagConflict($queueA);

        $this->actingAs($receptionistB)->post(route('edge.operations.resolve', $operation))->assertNotFound();

        $this->assertSame(EdgeSyncOperation::CONFLICT, $operation->refresh()->status);
    }

    private function markEverythingSent(): void
    {
        EdgeState::put('pushed_change_id', (int) DB::table('sync_changes')->max('id'));
    }

    private function flagConflict(Queue $queue): EdgeSyncOperation
    {
        return EdgeSyncOperation::query()->create([
            'clinic_id' => $queue->clinic_id,
            'idempotency_key' => (string) Str::uuid(),
            'entity_type' => 'queues',
            'entity_id' => $queue->id,
            'action' => 'sync',
            'status' => EdgeSyncOperation::CONFLICT,
            'last_error' => 'Di cloud statusnya sudah CANCELLED; perubahan dari PC cabang (WAITING) tidak dipakai.',
        ]);
    }
}
