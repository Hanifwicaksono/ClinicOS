<?php

namespace Tests\Feature;

use App\MedicalRecordStatus;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\EdgeNode;
use App\Models\EdgeSyncOperation;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\PatientBill;
use App\Models\PatientBillEntry;
use App\Models\PatientCashClosing;
use App\Models\Queue;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use App\QueueStatus;
use App\Services\BookingService;
use App\Services\Edge\BranchOfflineStatus;
use App\Services\Edge\EdgeCloudClient;
use App\Services\Edge\EdgeConnectionState;
use App\Services\Edge\EdgeHeartbeat;
use App\Services\Edge\EdgeNodeRegistrar;
use App\Services\Edge\EdgePullAgent;
use App\Services\Edge\EdgePullSource;
use App\Services\Edge\EdgeRowReceiver;
use App\Services\Edge\EdgeSignature;
use App\Services\Edge\EdgeState;
use App\Services\Edge\EdgeSyncAgent;
use App\Services\Edge\PendingSyncCounter;
use App\Services\Edge\SyncRowCodec;
use App\Services\PatientBillingService;
use App\Services\QueueWorkflowService;
use App\Services\VisitWorkflowService;
use App\Services\VoiceScribeService;
use App\VisitStatus;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue as QueueFacade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

/**
 * Offline-first Fase 1–4: Edge Node menyalin data kliniknya dari cloud, mengikuti perubahannya, dan
 * mengirim balik baris yang diubah di cabang.
 * Cloud = database test MySQL, Edge = SQLite di memori, dalam satu proses.
 */
class EdgeRowSyncTest extends TestCase
{
    use BuildsEdgeQueueContext;
    use RefreshDatabase;

    private string $cloud;

    private EdgeNode $node;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cloud = DB::getDefaultConnection();
        $this->seed(RoleAndPermissionSeeder::class);

        config(['database.connections.edge' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
        DB::purge('edge');
        Artisan::call('migrate', ['--database' => 'edge']);
        $this->onEdge(fn () => $this->seed(RoleAndPermissionSeeder::class));

        Http::fake(fn (Request $request) => $this->answerAsCloud($request));
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->cloud);
        DB::purge('edge');
        parent::tearDown();
    }

    public function test_new_node_copies_its_clinic_and_staff_can_log_in(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $clinic->update(['owner_user_id' => $receptionist->id]);
        $other = Clinic::factory()->create(['name' => 'Klinik Lain']);
        Patient::factory()->for($other)->create(['name' => 'Pasien Klinik Lain']);
        $this->registerNodeFor($clinic);

        $this->pullUntilIdle();

        $this->onEdge(function () use ($clinic, $receptionist, $queue): void {
            $this->assertSame(100, EdgePullAgent::snapshotProgress());
            $edgeClinic = Clinic::query()->where('uuid', $clinic->uuid)->sole();
            $edgeUser = User::query()->where('uuid', $receptionist->uuid)->sole();
            $edgeQueue = Queue::query()->where('uuid', $queue->uuid)->sole();

            $this->assertSame($edgeUser->id, $edgeClinic->owner_user_id, 'Relasi opsional yang datang belakangan diisi kemudian.');
            $this->assertTrue($edgeUser->hasRole('Receptionist'));
            $this->assertSame($queue->appointment->uuid, $edgeQueue->appointment->uuid);
            $this->assertSame($queue->display_number, $edgeQueue->display_number);
            $this->assertTrue($edgeQueue->appointment->doctor->services()->exists(), 'Tabel penghubung ikut tersalin.');
            $this->assertFalse(Clinic::query()->where('name', 'Klinik Lain')->exists(), 'Data klinik lain tidak boleh terkirim.');
            $this->assertFalse(Patient::withoutGlobalScopes()->where('name', 'Pasien Klinik Lain')->exists());
            $this->assertSame(0, DB::table('sync_changes')->count(), 'Data dari cloud tidak dicatat sebagai perubahan lokal.');
            $this->assertTrue(Auth::attempt(['email' => $edgeUser->email, 'password' => 'password']));
        });
    }

    public function test_node_follows_cloud_changes_but_keeps_unsent_local_edits(): void
    {
        ['clinic' => $clinic, 'queues' => [$first, $second]] = $this->edgeQueueContext(2);
        $service = Service::query()->where('clinic_id', $clinic->id)->firstOrFail();
        $this->registerNodeFor($clinic);
        $this->pullUntilIdle();

        $this->onEdge(fn () => Patient::withoutGlobalScopes()->where('uuid', $first->appointment->patient->uuid)->sole()->update(['phone' => '081200000001']));
        $first->appointment->patient->update(['phone' => '081299999999', 'address' => 'Alamat dari cloud']);
        $service->update(['name' => 'Konsultasi Umum Baru']);
        $secondUuid = $second->uuid;
        $second->delete();

        $this->pullUntilIdle();

        $this->onEdge(function () use ($first, $service, $secondUuid): void {
            $patient = Patient::withoutGlobalScopes()->where('uuid', $first->appointment->patient->uuid)->sole();
            $this->assertSame('081200000001', $patient->phone, 'Perubahan lokal yang belum terkirim tidak ditimpa.');
            $this->assertSame('Konsultasi Umum Baru', Service::query()->where('uuid', $service->uuid)->value('name'));
            $this->assertFalse(Queue::query()->where('uuid', $secondUuid)->exists(), 'Hapus di cloud ikut terhapus di Edge.');
        });
    }

    public function test_pull_endpoints_require_a_registered_node_signature(): void
    {
        $body = json_encode(['cursor' => 0]);

        $this->call('POST', route('edge.pull'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], $body)->assertUnauthorized();

        $node = $this->registerNodeFor(Clinic::factory()->create(), 'rahasia-pull');
        $this->signedPost(route('edge.pull'), ['cursor' => 0], $node, 'rahasia-pull')->assertOk()->assertJsonStructure(['changes', 'next_cursor', 'has_more']);
    }

    public function test_edge_refuses_changes_to_cloud_owned_settings(): void
    {
        ['admin' => $admin] = $this->edgeQueueContext();
        config(['edge.enabled' => true]);

        $this->actingAs($admin)->from(route('admin.services.index'))
            ->post(route('admin.services.store'), ['name' => 'Layanan Edge', 'price' => 10000])
            ->assertRedirect(route('admin.services.index'))
            ->assertSessionHasErrors('edge');

        $this->assertFalse(Service::query()->where('name', 'Layanan Edge')->exists());
    }

    public function test_walk_in_registered_and_checked_in_on_edge_reaches_cloud(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$booked]] = $this->edgeQueueContext();
        $this->registerNodeFor($clinic);
        $this->pullUntilIdle();

        $walkIn = $this->onEdge(function () use ($booked, $receptionist): Queue {
            $edgeClinic = Clinic::query()->sole();
            $edgeReceptionist = User::query()->where('uuid', $receptionist->uuid)->sole();
            $schedule = Queue::query()->where('uuid', $booked->uuid)->sole()->schedule;
            $patient = Patient::factory()->for($edgeClinic)->create(['name' => 'Pasien Walk-in Offline']);
            $result = app(BookingService::class)->book($edgeClinic, [
                'patient_id' => $patient->id,
                'doctor_id' => $schedule->doctor_id,
                'service_id' => $schedule->doctor->services()->value('services.id'),
                'doctor_schedule_id' => $schedule->id,
                'appointment_date' => now('Asia/Jakarta')->toDateString(),
                'idempotency_key' => (string) Str::uuid(),
            ], $edgeReceptionist, 'RECEPTIONIST');

            return app(QueueWorkflowService::class)->checkIn($result['appointment']->queue, $edgeReceptionist);
        });

        $stats = $this->pushFromEdge();

        $this->assertSame(0, $stats['failed'] + $stats['conflicts']);
        $cloudQueue = Queue::query()->where('uuid', $walkIn->uuid)->sole();
        $this->assertSame('A-002', $cloudQueue->display_number);
        $this->assertSame(QueueStatus::Waiting, $cloudQueue->status);
        $this->assertSame($clinic->id, $cloudQueue->clinic_id);
        $this->assertSame('Pasien Walk-in Offline', $cloudQueue->appointment->patient->name);
        $this->assertSame($booked->doctor_schedule_id, $cloudQueue->doctor_schedule_id, 'Relasi diterjemahkan ke id cloud.');
        $this->onEdge(fn () => $this->assertSame(0, app(PendingSyncCounter::class)->forClinic(Clinic::query()->value('id'))['pending']));
    }

    public function test_online_booking_reaches_edge_and_edge_check_in_beats_a_late_cloud_cancel(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$walkIn]] = $this->edgeQueueContext();
        $this->registerNodeFor($clinic);
        $online = app(BookingService::class)->book($clinic, [
            'patient_id' => Patient::factory()->for($clinic)->create()->id,
            'doctor_id' => $walkIn->doctor_id,
            'service_id' => $walkIn->appointment->service_id,
            'doctor_schedule_id' => $walkIn->doctor_schedule_id,
            'appointment_date' => now('Asia/Jakarta')->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
        ])['appointment']->queue;
        $this->assertSame('B-001', $online->display_number);
        $this->pullUntilIdle();

        $this->onEdge(fn () => app(QueueWorkflowService::class)->checkIn(
            Queue::query()->where('uuid', $online->uuid)->sole(),
            User::query()->where('uuid', $receptionist->uuid)->sole(),
        ));
        $online->update(['status' => QueueStatus::Cancelled, 'cancelled_at' => now()]);

        $this->pushFromEdge();

        $this->assertSame(QueueStatus::Waiting, $online->fresh()->status, 'Langkah yang lebih maju (check-in) menang.');
    }

    public function test_identity_changed_on_both_sides_keeps_cloud_value_and_is_flagged_on_edge(): void
    {
        ['clinic' => $clinic, 'queues' => [$queue]] = $this->edgeQueueContext();
        $patient = $queue->appointment->patient;
        $this->registerNodeFor($clinic);
        $this->pullUntilIdle();

        $this->onEdge(fn () => Patient::withoutGlobalScopes()->where('uuid', $patient->uuid)->sole()->update(['name' => 'Nama dari Cabang', 'phone' => '081211112222']));
        $patient->update(['name' => 'Nama dari Cloud']);

        $stats = $this->pushFromEdge();
        $this->pullUntilIdle();

        $this->assertSame(1, $stats['conflicts']);
        $this->assertSame('Nama dari Cloud', $patient->fresh()->name);
        $this->assertSame('081211112222', $patient->fresh()->phone, 'Kolom yang hanya diubah di cabang tetap dipakai.');
        $this->onEdge(function () use ($patient): void {
            $this->assertSame('Nama dari Cloud', Patient::withoutGlobalScopes()->where('uuid', $patient->uuid)->value('name'));
            $this->assertSame(EdgeSyncOperation::CONFLICT, EdgeSyncOperation::query()->sole()->status);
        });
    }

    public function test_cloud_rejects_rows_outside_the_node_clinic_and_cloud_owned_rows(): void
    {
        ['clinic' => $clinic] = $this->edgeQueueContext();
        $node = $this->registerNodeFor($clinic);
        $other = Patient::factory()->for(Clinic::factory()->create())->create(['name' => 'Pasien Klinik Lain']);
        $receiver = app(EdgeRowReceiver::class);
        $codec = app(SyncRowCodec::class);
        $foreign = $codec->encode('patients', DB::table('patients')->where('id', $other->id)->first());

        $overwrite = $receiver->receive($node, [...$foreign, 'data' => [...$foreign['data'], 'name' => 'Diubah'], 'previous' => null]);
        $insert = $receiver->receive($node, [...$foreign, 'uuid' => (string) Str::uuid7(), 'previous' => null]);
        $service = $receiver->receive($node, [...$codec->encode('services', DB::table('services')->where('clinic_id', $clinic->id)->first()), 'previous' => null]);

        $this->assertSame('rejected', $overwrite['outcome']);
        $this->assertSame('failed', $insert['outcome']);
        $this->assertSame('rejected', $service['outcome']);
        $this->assertSame(1, Patient::withoutGlobalScopes()->where('name', 'Pasien Klinik Lain')->count());
        $this->assertFalse(Patient::withoutGlobalScopes()->where('name', 'Diubah')->exists());
    }

    public function test_cloud_refuses_staff_queue_writes_for_a_branch_served_by_an_edge(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerNodeFor($clinic);

        $this->actingAs($receptionist)->from('/')
            ->post(route('queues.check-in', $queue))
            ->assertSessionHasErrors('edge');

        $this->assertSame(QueueStatus::Booked, $queue->fresh()->status);
    }

    public function test_visit_documented_on_edge_reaches_cloud_with_its_photo(): void
    {
        Storage::fake('local');
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerNodeFor($clinic);
        $this->pullUntilIdle();

        [$visitUuid, $photoPath] = $this->onEdge(function () use ($queue, $receptionist): array {
            $edgeQueue = Queue::query()->where('uuid', $queue->uuid)->sole();
            $doctorUser = Doctor::query()->sole()->user;
            app(QueueWorkflowService::class)->checkIn($edgeQueue, User::query()->where('uuid', $receptionist->uuid)->sole());
            app(QueueWorkflowService::class)->call($edgeQueue->refresh(), $doctorUser);
            $this->actingAs($doctorUser)->postJson(route('doctor.visits.start', $edgeQueue))->assertOk();
            $visit = Visit::query()->sole();
            $notes = ['subjective' => 'Demam dua hari, dicatat saat offline.', 'assessment' => 'Infeksi virus.', 'plan' => 'Kontrol tiga hari lagi.'];
            $this->putJson(route('doctor.visits.save', $visit), [...$this->recordVersions($visit), ...$notes, 'photos' => [UploadedFile::fake()->image('luka.png', 1, 1)]])->assertOk();
            $this->putJson(route('doctor.visits.complete', $visit), [...$this->recordVersions($visit->refresh()), ...$notes])->assertOk();

            return [$visit->uuid, $visit->medicalRecord->refresh()->photos[0]['path']];
        });

        $stats = $this->pushFromEdge();

        $this->assertSame(0, $stats['failed'] + $stats['conflicts']);
        $this->assertSame(1, $stats['files']);
        $visit = Visit::query()->where('uuid', $visitUuid)->sole();
        $this->assertSame(VisitStatus::Completed, $visit->status);
        $this->assertSame(MedicalRecordStatus::Final, $visit->medicalRecord->status);
        $this->assertSame('Demam dua hari, dicatat saat offline.', $visit->medicalRecord->subjective);
        $this->assertSame($photoPath, $visit->medicalRecord->photos[0]['path']);
        $this->assertSame(QueueStatus::Completed, $queue->fresh()->status);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/edge-sync/files/upload') && $request['path'] === $photoPath);
        $this->onEdge(fn () => $this->assertSame(0, DB::table('edge_file_uploads')->count()));
    }

    public function test_draft_saved_again_on_edge_replaces_its_diagnoses_and_prescription_on_cloud(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerNodeFor($clinic);
        $this->pullUntilIdle();
        $draft = fn (string $medicine): array => [
            'subjective' => 'Batuk.',
            'diagnoses' => [['name' => 'ISPA', 'is_primary' => true]],
            'prescription_items' => [['medicine_name' => $medicine, 'dosage' => '500 mg', 'frequency' => '3x1', 'quantity' => 10]],
        ];

        $visitUuid = $this->onEdge(function () use ($queue, $receptionist, $draft): string {
            $edgeQueue = Queue::query()->where('uuid', $queue->uuid)->sole();
            $doctorUser = Doctor::query()->sole()->user;
            app(QueueWorkflowService::class)->checkIn($edgeQueue, User::query()->where('uuid', $receptionist->uuid)->sole());
            app(QueueWorkflowService::class)->call($edgeQueue->refresh(), $doctorUser);
            $this->actingAs($doctorUser)->postJson(route('doctor.visits.start', $edgeQueue))->assertOk();
            $visit = Visit::query()->sole();
            $this->putJson(route('doctor.visits.save', $visit), [...$this->recordVersions($visit), ...$draft('Amoksisilin')])->assertOk();

            return $visit->uuid;
        });
        $this->pushFromEdge();

        $this->onEdge(function () use ($visitUuid, $draft): void {
            $visit = Visit::query()->where('uuid', $visitUuid)->sole();
            $this->actingAs(Doctor::query()->sole()->user)
                ->putJson(route('doctor.visits.save', $visit), [...$this->recordVersions($visit), ...$draft('Parasetamol')])
                ->assertOk();
        });
        $stats = $this->pushFromEdge();

        $this->assertSame(0, $stats['failed'] + $stats['conflicts']);
        $record = Visit::query()->where('uuid', $visitUuid)->sole()->medicalRecord;
        $this->assertCount(1, $record->diagnoses);
        $this->assertSame(['Parasetamol'], $record->prescription->items->pluck('medicine_name')->all());
    }

    public function test_cloud_moves_only_photos_of_the_node_clinic(): void
    {
        Storage::fake('local');
        $node = $this->registerNodeFor(Clinic::factory()->create(), 'rahasia-foto');
        $foreignPath = 'medical-records/99/fotoklinikLain.jpg';
        MedicalRecord::factory()->create(['photos' => [['path' => $foreignPath, 'name' => 'x.jpg']]]);
        Storage::disk('local')->put($foreignPath, 'isi-foto');

        $this->signedPost(route('edge.files.download'), ['path' => $foreignPath], $node, 'rahasia-foto')->assertNotFound();
        $this->signedPost(route('edge.files.upload'), ['path' => $foreignPath, 'content' => base64_encode('timpa')], $node, 'rahasia-foto')->assertConflict();
        $this->signedPost(route('edge.files.download'), ['path' => '../.env'], $node, 'rahasia-foto')->assertUnprocessable();
        $this->assertSame('isi-foto', Storage::disk('local')->get($foreignPath));
    }

    public function test_voice_scribe_is_offered_only_while_the_edge_is_online(): void
    {
        $clinic = Clinic::factory()->create();
        config(['voice.enabled' => true, 'voice.clinic_ids' => [(string) $clinic->id], 'voice.provider' => 'fake']);
        $scribe = app(VoiceScribeService::class);
        $this->enableEdgeMode();

        app(EdgeConnectionState::class)->markWan(true);
        $this->assertTrue($scribe->enabledFor($clinic->id));

        app(EdgeConnectionState::class)->markWan(false);
        $this->assertFalse($scribe->enabledFor($clinic->id));
        $this->assertTrue($scribe->configuredFor($clinic->id), 'Tetap dikenali agar layar memberi keterangan "butuh internet".');
    }

    public function test_cash_paid_on_edge_reaches_cloud_and_is_closed_there(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => [$queue]] = $this->edgeQueueContext();
        $this->registerNodeFor($clinic);
        $this->pullUntilIdle();

        [$billUuid, $edgeCash, $billNumber] = $this->onEdge(function () use ($queue, $receptionist): array {
            $edgeQueue = Queue::query()->where('uuid', $queue->uuid)->sole();
            $staff = User::query()->where('uuid', $receptionist->uuid)->sole();
            $doctorUser = Doctor::query()->sole()->user;
            app(QueueWorkflowService::class)->checkIn($edgeQueue, $staff);
            app(QueueWorkflowService::class)->call($edgeQueue->refresh(), $staff);
            $visit = app(VisitWorkflowService::class)->start($edgeQueue->refresh(), $doctorUser)['visit'];
            app(VisitWorkflowService::class)->complete($visit, $doctorUser, [...$this->recordVersions($visit), 'subjective' => 'Batuk', 'assessment' => 'ISPA', 'plan' => 'Istirahat']);
            $bill = app(PatientBillingService::class)->forAppointment($edgeQueue->appointment);
            app(PatientBillingService::class)->recordTransaction($bill, $staff, ['request_id' => (string) Str::uuid(), 'kind' => 'PAYMENT', 'amount' => '40000', 'method' => 'CASH', 'funds_received_confirmed' => true]);

            $this->actingAs($staff)->from('/')->post(route('patient-billing.closings.store'), ['request_id' => (string) Str::uuid(), 'opening_cash' => '0', 'counted_cash' => '40000', 'counted_qris' => '0', 'counted_transfer' => '0'])
                ->assertSessionHasErrors('edge');

            return [$bill->uuid, (int) $bill->entries()->sum('cash_delta_minor'), $bill->refresh()->bill_number];
        });

        $stats = $this->pushFromEdge();

        $this->assertSame(0, $stats['failed'] + $stats['conflicts']);
        $bill = PatientBill::query()->where('uuid', $billUuid)->sole();
        $this->assertSame(4000000, $edgeCash);
        $this->assertSame($edgeCash, (int) $bill->entries()->sum('cash_delta_minor'), 'Total kas cloud sama dengan PC cabang.');
        $this->assertSame($billNumber, $bill->bill_number);
        $this->assertStringContainsString('-C1-', (string) $bill->bill_number);

        $this->app['auth']->forgetGuards();
        $this->actingAs($receptionist)->post(route('patient-billing.closings.store'), ['request_id' => (string) Str::uuid(), 'opening_cash' => '0', 'counted_cash' => '40000', 'counted_qris' => '0', 'counted_transfer' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertSame('APPROVED', PatientCashClosing::query()->sole()->status);
        $this->get(route('patient-billing.closings.index'))->assertDontSee('data-closing-stale-nodes', false);

        $this->travel(11)->minutes();
        $this->get(route('patient-billing.closings.index'))->assertSee('data-closing-stale-nodes', false);
    }

    public function test_branch_pc_is_activated_with_one_time_code_checked_for_version_and_revoked(): void
    {
        ['clinic' => $clinic] = $this->edgeQueueContext();
        $branch = $clinic->branches()->sole();
        $admin = User::factory()->forClinic($clinic)->create();
        $admin->assignRole('Clinic Admin');

        $code = $this->actingAs($admin)->post(route('admin.branches.edge-code', $branch))->assertSessionHas('edge_activation')->getSession()->get('edge_activation')['code'];
        $environment = storage_path('framework/testing/edge-activate-'.Str::random(8));
        File::ensureDirectoryExists($environment);
        File::put($environment.'/.env', "APP_NAME=ClinicOS\nEDGE_MODE=false\n");
        $this->app->useEnvironmentPath($environment);
        Http::fake(fn (Request $request) => $this->answerAsCloud($request));

        try {
            $this->artisan('edge:activate', ['code' => strtolower($code), '--cloud' => 'http://localhost', '--name' => 'PC Depan'])->assertSuccessful();
            $written = File::get($environment.'/.env');
        } finally {
            File::deleteDirectory($environment);
        }

        $node = EdgeNode::query()->where('clinic_branch_id', $branch->id)->sole();
        $this->assertStringContainsString("EDGE_NODE_KEY={$node->node_key}", $written);
        $this->assertStringContainsString('EDGE_MODE=true', $written);
        $this->assertStringContainsString("EDGE_BRANCH_CODE={$branch->code}", $written);
        $this->assertStringContainsString('EDGE_NODE_NAME="PC Depan"', $written);
        $this->assertStringNotContainsString('EDGE_MODE=false', $written);
        preg_match('/^EDGE_NODE_SECRET=(.+)$/m', $written, $secret);
        $this->postJson(route('edge.activate'), ['code' => $code, 'name' => 'PC Lain'])->assertStatus(422);

        $this->signedPost(route('edge.pull'), ['cursor' => 0], $node, $secret[1], protocol: 999)
            ->assertStatus(409)->assertJsonFragment(['message' => 'PC cabang perlu diperbarui: versinya tidak cocok dengan cloud. Jalankan ulang installer; data di PC cabang tetap aman.']);
        $this->signedPost(route('edge.pull'), ['cursor' => 0], $node, $secret[1])->assertOk();

        $this->actingAs($admin)->post(route('admin.branches.edge-revoke', $branch))->assertSessionHas('status');
        $this->signedPost(route('edge.pull'), ['cursor' => 0], $node, $secret[1])->assertUnauthorized();
    }

    public function test_activation_code_expires(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist] = $this->edgeQueueContext();
        $code = app(EdgeNodeRegistrar::class)->issueCode($clinic->branches()->sole(), $receptionist);

        $this->travel(EdgeNodeRegistrar::CODE_TTL_HOURS + 1)->hours();

        $this->postJson(route('edge.activate'), ['code' => $code, 'name' => 'PC Depan'])->assertStatus(422);
        $this->assertSame(0, EdgeNode::query()->count());
    }

    public function test_branch_pc_reports_its_condition_to_the_offline_mode_page(): void
    {
        ['clinic' => $clinic] = $this->edgeQueueContext();
        $admin = User::factory()->forClinic($clinic)->create();
        $admin->assignRole('Clinic Admin');
        $this->actingAs($admin)->get(route('admin.offline.index'))->assertOk()->assertSee('data-offline-state="none"', false)->assertSee('data-offline-installer-pending', false);

        $this->registerNodeFor($clinic);
        $this->get(route('admin.offline.cards'))->assertSee('data-offline-state="waiting"', false);
        $this->pullUntilIdle();

        $this->onEdge(fn () => $this->assertTrue(app(EdgeHeartbeat::class)->send(), 'Salinan awal tidak boleh menghabiskan jatah heartbeat.'));

        $status = $this->node->refresh()->status;
        $this->assertSame(100, $status['snapshot_progress']);
        $this->assertSame(EdgeCloudClient::PROTOCOL, $status['protocol']);
        $this->assertNotContains('Belum ada cadangan database dalam 36 jam terakhir.', $status['reasons'], 'PC baru belum sempat membuat cadangan malam; itu bukan masalah.');

        $this->travel(37)->hours();
        $this->onEdge(fn () => app(EdgeHeartbeat::class)->send());
        $this->actingAs($admin)->get(route('admin.offline.cards'))
            ->assertSee('data-offline-state="yellow"', false)
            ->assertSee('Belum ada cadangan database dalam 36 jam terakhir.');

        $this->travel(BranchOfflineStatus::QUIET_MINUTES + 1)->minutes();
        $this->get(route('admin.offline.cards'))->assertSee('data-offline-state="quiet"', false);
    }

    public function test_heartbeat_rejects_addresses_that_are_not_plain_lan_links(): void
    {
        ['clinic' => $clinic] = $this->edgeQueueContext();
        $node = $this->registerNodeFor($clinic);

        $payload = ['level' => 'green', 'headline' => 'Semua baik', 'reasons' => [], 'lan_urls' => ['javascript:alert(1)'], 'snapshot_progress' => 100, 'pending' => 0, 'protocol' => EdgeCloudClient::PROTOCOL];
        $this->signedPost(route('edge.heartbeat'), $payload, $node, 'rahasia-edge-test')->assertStatus(422);
        $this->signedPost(route('edge.heartbeat'), [...$payload, 'lan_urls' => ['http://192.168.1.10']], $node, 'rahasia-edge-test')->assertOk();

        $this->assertSame(['http://192.168.1.10'], $node->refresh()->status['lan_urls']);
    }

    /** S1 + S4: a whole offline session reaches the cloud once, even when the PC repeats a push the cloud already applied. */
    public function test_offline_session_reaches_cloud_once_even_when_the_push_is_repeated(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist, 'queues' => $queues] = $this->edgeQueueContext(3);
        $this->registerNodeFor($clinic);
        $this->pullUntilIdle();

        $edgeCounts = $this->onEdge(function () use ($queues, $receptionist): array {
            $staff = User::query()->where('uuid', $receptionist->uuid)->sole();
            $doctorUser = Doctor::query()->sole()->user;
            $schedule = Queue::query()->where('uuid', $queues[0]->uuid)->sole()->schedule;
            $walkIn = Patient::factory()->for(Clinic::query()->sole())->create(['name' => 'Pasien Baru Offline']);
            $booked = app(BookingService::class)->book(Clinic::query()->sole(), [
                'patient_id' => $walkIn->id, 'doctor_id' => $schedule->doctor_id, 'service_id' => $schedule->doctor->services()->value('services.id'),
                'doctor_schedule_id' => $schedule->id, 'appointment_date' => now('Asia/Jakarta')->toDateString(), 'idempotency_key' => (string) Str::uuid(),
            ], $staff, 'RECEPTIONIST');
            $edgeQueues = [...array_map(fn (Queue $queue): Queue => Queue::query()->where('uuid', $queue->uuid)->sole(), $queues), $booked['appointment']->queue];

            foreach ($edgeQueues as $queue) {
                app(QueueWorkflowService::class)->checkIn($queue->refresh(), $staff);
                app(QueueWorkflowService::class)->call($queue->refresh(), $staff);
                $visit = app(VisitWorkflowService::class)->start($queue->refresh(), $doctorUser)['visit'];
                app(VisitWorkflowService::class)->complete($visit, $doctorUser, [...$this->recordVersions($visit), 'subjective' => 'Demam', 'assessment' => 'Observasi', 'plan' => 'Kontrol']);
                $bill = app(PatientBillingService::class)->forAppointment($queue->appointment);
                app(PatientBillingService::class)->recordTransaction($bill, $staff, ['request_id' => (string) Str::uuid(), 'kind' => 'PAYMENT', 'amount' => '40000', 'method' => 'CASH', 'funds_received_confirmed' => true]);
            }

            return $this->syncedCounts();
        });

        $this->assertSame(0, $this->pushFromEdge()['failed']);
        $this->onEdge(fn () => EdgeState::put('pushed_change_id', 0));
        $repeat = $this->pushFromEdge();

        $this->assertSame(0, $repeat['failed'] + $repeat['conflicts'], 'Kiriman ulang diterima tanpa konflik.');
        $this->assertSame($edgeCounts, $this->syncedCounts($clinic->id), 'Cloud punya semua data tepat satu kali.');
        $this->assertSame(1, Patient::query()->where('clinic_id', $clinic->id)->where('name', 'Pasien Baru Offline')->count());
    }

    /** S5 */
    public function test_staff_deactivated_on_cloud_is_locked_out_of_the_edge(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist] = $this->edgeQueueContext();
        $this->registerNodeFor($clinic);
        $this->pullUntilIdle();

        $receptionist->update(['is_active' => false]);
        $this->pullUntilIdle();

        $this->onEdge(function () use ($receptionist): void {
            $edgeUser = User::query()->where('uuid', $receptionist->uuid)->sole();
            $this->assertFalse($edgeUser->is_active);
            $this->actingAs($edgeUser)->get(route('dashboard'))->assertRedirect();
            $this->assertGuest();
        });
    }

    /**
     * Row counts of the tables an offline session writes, with the bill numbers, to compare cloud and Edge.
     *
     * @return array<string, mixed>
     */
    private function syncedCounts(?int $clinicId = null): array
    {
        $clinicId ??= Clinic::query()->value('id');
        $bills = PatientBill::query()->where('clinic_id', $clinicId);

        return [
            'patients' => Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->count(),
            'visits' => Visit::withoutGlobalScopes()->where('clinic_id', $clinicId)->count(),
            'medical_records' => MedicalRecord::withoutGlobalScopes()->whereIn('visit_id', Visit::withoutGlobalScopes()->where('clinic_id', $clinicId)->select('id'))->count(),
            'bill_entries' => PatientBillEntry::query()->whereIn('patient_bill_id', (clone $bills)->select('id'))->count(),
            'cash' => (int) PatientBillEntry::query()->whereIn('patient_bill_id', (clone $bills)->select('id'))->sum('cash_delta_minor'),
            'bill_numbers' => (clone $bills)->orderBy('bill_number')->pluck('bill_number')->all(),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function signedPost(string $url, array $payload, EdgeNode $node, string $secret, int $protocol = EdgeCloudClient::PROTOCOL): TestResponse
    {
        $body = json_encode($payload);
        $timestamp = now()->getTimestamp();

        return $this->call('POST', $url, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_EDGE_NODE' => $node->node_key,
            'HTTP_X_EDGE_TIMESTAMP' => (string) $timestamp, 'HTTP_X_EDGE_SIGNATURE' => EdgeSignature::sign($secret, $timestamp, $body),
            'HTTP_X_EDGE_PROTOCOL' => (string) $protocol,
        ], $body);
    }

    private function registerNodeFor(Clinic $clinic, string $secret = 'rahasia-edge-test'): EdgeNode
    {
        return $this->node = EdgeNode::query()->create([
            'clinic_id' => $clinic->id,
            'clinic_branch_id' => $clinic->branches()->value('id'),
            'name' => 'PC Cabang',
            'node_key' => 'edge_test_node',
            'secret' => $secret,
        ]);
    }

    private function pullUntilIdle(): void
    {
        $this->travel(EdgePullSource::SETTLE_SECONDS + 1)->seconds();

        $this->onEdge(function (): void {
            do {
                $stats = app(EdgePullAgent::class)->run();
                $this->assertNull($stats['error']);
            } while (! EdgeState::get('snapshot_done', false));
        });
    }

    /** @return array{sent: int, applied: int, conflicts: int, failed: int} */
    private function pushFromEdge(): array
    {
        $this->travel(EdgeSyncAgent::SETTLE_SECONDS + 1)->seconds();

        return $this->onEdge(function (): array {
            $stats = app(EdgeSyncAgent::class)->run();
            $this->assertNull($stats['error']);

            return $stats;
        });
    }

    /** Forwards the node's signed request to the real cloud route, so signature, validation and scope all run. */
    private function answerAsCloud(Request $request)
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];

        foreach ($request->headers() as $name => $values) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $values[0];
        }

        $response = $this->onCloud(fn () => $this->call('POST', parse_url($request->url(), PHP_URL_PATH), [], [], [], $server, $request->body()));

        return Http::response($response->json(), $response->status());
    }

    private function onEdge(\Closure $callback): mixed
    {
        $previous = DB::getDefaultConnection();
        $this->useConnection('edge');
        $this->enableEdgeMode();
        config(['edge.branch_code' => 'C1']);

        try {
            return $callback();
        } finally {
            $this->useConnection($previous);
            config(['edge.enabled' => $previous === 'edge']);
        }
    }

    private function onCloud(\Closure $callback): mixed
    {
        $previous = DB::getDefaultConnection();
        $this->useConnection($this->cloud);
        config(['edge.enabled' => false]);

        try {
            return $callback();
        } finally {
            $this->useConnection($previous);
            config(['edge.enabled' => $previous === 'edge']);
        }
    }

    /** The database queue binds to the default connection when first resolved, so it is rebuilt on each switch. */
    private function useConnection(string $connection): void
    {
        DB::setDefaultConnection($connection);
        app()->forgetInstance('queue');
        app()->forgetInstance('queue.connection');
        QueueFacade::clearResolvedInstance('queue');
    }
}
