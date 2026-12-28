<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\Concerns\Syncable;
use App\Models\EdgeNode;
use App\Models\Patient;
use App\Models\Queue;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DocumentNumberGenerator;
use App\Services\Edge\SyncRegistry;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

/** Fase 0 offline-first: identitas baris, catatan perubahan, kode cabang, dan penomoran yang tidak bentrok. */
class OfflineFoundationTest extends TestCase
{
    use BuildsEdgeQueueContext;
    use RefreshDatabase;

    public function test_every_table_is_classified_for_sync_exactly_once(): void
    {
        $classified = [...array_keys(SyncRegistry::TABLES), ...array_keys(SyncRegistry::PIVOTS), ...SyncRegistry::LOCAL];
        $tables = collect(Schema::getTableListing(Schema::getCurrentSchemaName(), false))->reject(fn (string $name): bool => str_starts_with($name, 'sqlite_'))->sort()->values()->all();

        $this->assertSame([], array_values(array_diff($tables, $classified)), 'Tabel baru belum dimasukkan ke SyncRegistry.');
        $this->assertSame([], array_values(array_diff($classified, $tables)), 'SyncRegistry menyebut tabel yang tidak ada.');
        $this->assertSame(count($classified), count(array_unique($classified)), 'Tabel tercatat di lebih dari satu kelompok.');
    }

    public function test_every_synced_table_has_a_uuid_and_a_syncable_model(): void
    {
        $syncableTables = collect(glob(app_path('Models/*.php')))
            ->map(fn (string $file): string => 'App\\Models\\'.basename($file, '.php'))
            ->filter(fn (string $class): bool => is_subclass_of($class, Model::class) && in_array(Syncable::class, class_uses_recursive($class), true))
            ->map(fn (string $class): string => (new $class)->getTable())
            ->sort()->values()->all();

        $this->assertSame(collect(array_keys(SyncRegistry::TABLES))->sort()->values()->all(), $syncableTables);

        foreach (array_keys(SyncRegistry::TABLES) as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'uuid'), "{$table} belum punya kolom uuid.");
            $this->assertTrue(
                $table === 'clinics' || Schema::hasColumn($table, 'clinic_id') || isset(SyncRegistry::CLINIC_PATH[$table]) || isset(SyncRegistry::GLOBAL[$table]),
                "{$table} tidak punya jalur ke klinik, jadi tidak bisa dibatasi per Edge Node.",
            );
        }

        $this->assertNotEmpty(SyncRegistry::applyOrder(), 'Urutan penerapan harus bisa disusun tanpa siklus relasi wajib.');
    }

    public function test_writes_to_a_synced_model_are_logged_with_its_uuid(): void
    {
        $patient = Patient::factory()->create();
        $patient->update(['name' => 'Nama Baru']);
        $patient->save();
        $patient->delete();

        $changes = DB::table('sync_changes')->where('table_name', 'patients')->orderBy('id')->get();

        $this->assertTrue(str($patient->uuid)->isUuid());
        $this->assertSame(['upsert', 'upsert', 'delete'], $changes->pluck('operation')->all(), 'Simpan tanpa perubahan tidak boleh dicatat.');
        $this->assertSame([$patient->uuid], $changes->pluck('row_uuid')->unique()->values()->all());
        $this->assertSame($patient->clinic_id, (int) $changes->first()->clinic_id);
    }

    public function test_branches_get_permanent_codes_in_creation_order(): void
    {
        $clinic = Clinic::factory()->create();
        $first = ClinicBranch::factory()->for($clinic)->create();
        $second = ClinicBranch::factory()->for($clinic)->create();
        $first->delete();
        $third = ClinicBranch::factory()->for($clinic)->create();

        $this->assertSame(['C1', 'C2', 'C3'], [$first->code, $second->code, $third->code]);
    }

    public function test_edge_numbers_carry_the_branch_code_and_their_own_counter(): void
    {
        $patient = Patient::factory()->create();
        config(['edge.enabled' => true, 'edge.branch_code' => 'c2']);
        $numbers = app(DocumentNumberGenerator::class);
        $clinicId = $patient->clinic_id;

        $this->assertSame(sprintf('RM-%04d-C2-000001', $clinicId), $numbers->generate($patient));
        $this->assertSame(sprintf('RM-%04d-C2-000002', $clinicId), $numbers->generate($patient));
        $this->assertSame("BILL-{$clinicId}-C2-00000001", $numbers->forRow('BILL', $clinicId, 999));

        $patient->forceFill(['medical_record_number' => sprintf('RM-%04d-C2-000041', $clinicId)])->save();
        $this->assertSame(sprintf('RM-%04d-C2-000042', $clinicId), $numbers->generate($patient), 'PC pengganti melanjutkan setelah nomor dari PC lama.');

        config(['edge.enabled' => false]);
        $this->assertSame("BILL-{$clinicId}-00000999", $numbers->forRow('BILL', $clinicId, 999), 'Cloud tetap memakai nomor dari ID.');
    }

    public function test_edge_numbering_refuses_to_run_without_a_branch_code(): void
    {
        $patient = Patient::factory()->create();
        config(['edge.enabled' => true, 'edge.branch_code' => null]);

        $this->expectException(LogicException::class);

        app(DocumentNumberGenerator::class)->generate($patient);
    }

    public function test_cloud_bookings_for_a_branch_with_an_edge_node_use_their_own_queue_series(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        ['clinic' => $clinic, 'queues' => [$beforeEdge]] = $this->edgeQueueContext();
        $branchId = $beforeEdge->schedule->clinic_branch_id;
        EdgeNode::query()->create(['clinic_id' => $clinic->id, 'clinic_branch_id' => $branchId, 'name' => 'PC Cabang', 'node_key' => 'edge_series', 'secret' => 'rahasia']);

        $online = $this->bookAnotherPatient($clinic, $beforeEdge);
        config(['edge.enabled' => true]);
        $walkIn = $this->bookAnotherPatient($clinic, $beforeEdge);

        $this->assertSame(['A-001', ''], [$beforeEdge->display_number, $beforeEdge->number_series]);
        $this->assertSame(['B-001', 'online'], [$online->display_number, $online->number_series]);
        $this->assertSame(['A-002', ''], [$walkIn->display_number, $walkIn->number_series], 'Walk-in di Edge melanjutkan seri cabang.');
    }

    public function test_edge_node_is_registered_for_one_branch_only_once(): void
    {
        $clinic = Clinic::factory()->create();
        ClinicBranch::factory()->for($clinic)->create();
        $second = ClinicBranch::factory()->for($clinic)->create();

        $this->artisan('edge:node-create', ['clinic' => $clinic->id, 'name' => 'PC Cabang'])->assertFailed();
        $this->artisan('edge:node-create', ['clinic' => $clinic->id, 'name' => 'PC Cabang', '--branch' => 'c2'])
            ->expectsOutputToContain('EDGE_BRANCH_CODE=C2')->assertSuccessful();
        $this->artisan('edge:node-create', ['clinic' => $clinic->id, 'name' => 'PC Lain', '--branch' => 'C2'])->assertFailed();

        $this->assertSame($second->id, EdgeNode::query()->sole()->clinic_branch_id);
    }

    private function bookAnotherPatient(Clinic $clinic, Queue $sameSessionAs): Queue
    {
        $appointment = $sameSessionAs->appointment;
        $result = app(BookingService::class)->book($clinic, [
            'patient_id' => Patient::factory()->for($clinic)->create()->id,
            'doctor_id' => $appointment->doctor_id,
            'service_id' => $appointment->service_id,
            'doctor_schedule_id' => $appointment->doctor_schedule_id,
            'appointment_date' => $sameSessionAs->queue_date->toDateString(),
            'idempotency_key' => str()->uuid()->toString(),
        ], User::query()->whereHas('roles', fn ($query) => $query->where('name', 'Receptionist'))->where('clinic_id', $clinic->id)->firstOrFail(), 'RECEPTIONIST');

        return $result['appointment']->queue;
    }
}
