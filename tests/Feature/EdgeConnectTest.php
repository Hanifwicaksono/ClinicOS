<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\EdgeNode;
use App\Services\Edge\EdgeNodeRegistrar;
use App\Services\SubscriptionService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

class EdgeConnectTest extends TestCase
{
    use BuildsEdgeQueueContext;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_admin_login_lists_branches_and_registers_the_pc(): void
    {
        ['clinic' => $clinic, 'admin' => $admin] = $this->edgeQueueContext();
        $branch = $clinic->branches()->firstOrFail();

        $listed = $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('branches.0.code', $branch->code)
            ->assertJsonPath('branches.0.pc_name', null);

        $this->postJson(route('edge.cloud-connect.register'), ['token' => $listed->json('token'), 'branch_id' => $branch->id, 'name' => 'PC-RESEPSIONIS'])
            ->assertOk()
            ->assertJsonPath('branch_code', $branch->code)
            ->assertJsonStructure(['node_key', 'node_secret']);

        $this->assertSame('PC-RESEPSIONIS', EdgeNode::query()->where('clinic_branch_id', $branch->id)->where('is_active', true)->sole()->name);
        $this->assertTrue(AuditLog::query()->where('action', 'edge.node.connected')->exists());
        $this->postJson(route('edge.cloud-connect.register'), ['token' => $listed->json('token'), 'branch_id' => $branch->id, 'name' => 'PC-LAIN'])
            ->assertStatus(422);
    }

    public function test_branch_with_a_pc_is_replaced_only_when_asked(): void
    {
        ['clinic' => $clinic, 'admin' => $admin] = $this->edgeQueueContext();
        $branch = $clinic->branches()->firstOrFail();
        app(EdgeNodeRegistrar::class)->register($branch, 'PC-LAMA');
        $token = $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'password'])
            ->assertJsonPath('branches.0.pc_name', 'PC-LAMA')
            ->json('token');

        $this->postJson(route('edge.cloud-connect.register'), ['token' => $token, 'branch_id' => $branch->id, 'name' => 'PC-BARU'])->assertStatus(409);
        $this->postJson(route('edge.cloud-connect.register'), ['token' => $token, 'branch_id' => $branch->id, 'name' => 'PC-BARU', 'replace' => true])->assertOk();

        $this->assertSame(['PC-BARU'], EdgeNode::query()->where('clinic_branch_id', $branch->id)->where('is_active', true)->pluck('name')->all());
    }

    public function test_only_active_clinic_admins_can_connect_a_pc(): void
    {
        ['receptionist' => $receptionist, 'admin' => $admin] = $this->edgeQueueContext();

        $this->postJson(route('edge.cloud-connect.branches'), ['email' => $receptionist->email, 'password' => 'password'])->assertForbidden();
        $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'salah'])->assertStatus(422);
        $admin->update(['is_active' => false]);
        $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'password'])->assertForbidden();
        $this->postJson(route('edge.cloud-connect.register'), ['token' => str_repeat('x', 48), 'branch_id' => 1, 'name' => 'PC'])->assertStatus(422);
    }

    public function test_unverified_email_and_repeated_wrong_passwords_are_refused(): void
    {
        ['admin' => $admin] = $this->edgeQueueContext();
        $admin->forceFill(['email_verified_at' => null])->save();
        $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'password'])->assertForbidden();

        $admin->forceFill(['email_verified_at' => now()])->save();
        foreach (range(1, 5) as $attempt) {
            $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'salah'])->assertStatus(422);
        }
        $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'password'])->assertStatus(429);
    }

    public function test_branch_of_another_clinic_or_a_lapsed_subscription_is_refused(): void
    {
        ['admin' => $admin] = $this->edgeQueueContext();
        ['clinic' => $otherClinic] = $this->edgeQueueContext();
        $token = $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'password'])->json('token');

        $this->postJson(route('edge.cloud-connect.register'), ['token' => $token, 'branch_id' => $otherClinic->branches()->value('id'), 'name' => 'PC'])->assertStatus(422);

        $this->mock(SubscriptionService::class)->shouldReceive('allowsOperationalWrites')->andReturnFalse();
        $this->postJson(route('edge.cloud-connect.branches'), ['email' => $admin->email, 'password' => 'password'])->assertForbidden();
        $this->assertSame(0, EdgeNode::query()->count());
    }

    public function test_unconnected_branch_pc_walks_the_owner_through_connecting(): void
    {
        $envDirectory = sys_get_temp_dir().'/clinicos-edge-connect-'.uniqid();
        mkdir($envDirectory);
        file_put_contents($envDirectory.'/.env', "APP_NAME=ClinicOS\nEDGE_MODE=true\n");
        $this->app->useEnvironmentPath($envDirectory);
        config(['edge.enabled' => true, 'edge.node_key' => null, 'edge.cloud_url' => 'https://cloud.clinicos.test']);
        Http::fake([
            'cloud.clinicos.test/edge-sync/connect/branches' => Http::response(['token' => str_repeat('t', 48), 'clinic_name' => 'Klinik Uji', 'branches' => [['id' => 7, 'code' => 'C1', 'name' => 'Cabang Utama', 'pc_name' => null]]]),
            'cloud.clinicos.test/edge-sync/connect' => Http::response(['node_key' => 'edge_baru', 'node_secret' => 'rahasia baru', 'node_name' => 'PC-KASIR', 'branch_code' => 'C1', 'branch_name' => 'Cabang Utama', 'cloud_url' => 'https://cloud.clinicos.test']),
        ]);

        $this->get(route('login'))->assertRedirect(route('edge.connect.show'));
        $this->post(route('edge.connect.login'), ['email' => 'owner@klinik.test', 'password' => 'rahasia'])->assertRedirect(route('edge.connect.show'));
        $this->get(route('edge.connect.show'))->assertOk()->assertSee('Cabang Utama')->assertDontSee('rahasia');
        $this->post(route('edge.connect.register'), ['branch_id' => 7])->assertRedirect(route('admin.login'));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://cloud.clinicos.test/edge-sync/connect' && $request['token'] === str_repeat('t', 48) && $request['branch_id'] === 7);
        $env = file_get_contents($envDirectory.'/.env');
        $this->assertStringContainsString('EDGE_NODE_KEY=edge_baru', $env);
        $this->assertStringContainsString('EDGE_NODE_SECRET="rahasia baru"', $env);
        $this->assertStringContainsString('EDGE_BRANCH_CODE=C1', $env);
        $this->assertStringNotContainsString('owner@klinik.test', $env, 'Login owner tidak disimpan di PC.');
    }

    public function test_branch_pc_pages_open_on_localhost_when_app_url_is_its_lan_ip(): void
    {
        config(['app.url' => 'http://172.27.75.45', 'edge.enabled' => true, 'edge.node_key' => null]);
        Route::setRoutes(new RouteCollection);
        Route::middleware('web')->group(base_path('routes/web.php'));
        Route::getRoutes()->refreshNameLookups();

        $this->get('http://localhost/edge/connect')->assertOk()->assertSee('Hubungkan PC ini');
        $this->get('http://172.27.75.45/edge/connect')->assertOk();

        config(['edge.node_key' => 'edge_terhubung']);
        $this->get('http://localhost/')->assertRedirect(route('admin.login'));
        $this->get('http://localhost/receptionist/dashboard')->assertRedirect(route('admin.login'));
    }

    public function test_connect_page_does_not_exist_on_the_cloud_or_a_connected_pc(): void
    {
        $this->get(route('edge.connect.show'))->assertNotFound();
        $this->get(route('login'))->assertOk();

        $this->enableEdgeMode();
        $this->get(route('edge.connect.show'))->assertNotFound();
    }

    public function test_owner_password_is_not_sent_to_a_cloud_without_https(): void
    {
        config(['edge.enabled' => true, 'edge.node_key' => null, 'edge.cloud_url' => 'http://clinicos.example']);
        Http::fake();

        $this->post(route('edge.connect.login'), ['email' => 'owner@klinik.test', 'password' => 'rahasia'])->assertSessionHasErrors('email');

        Http::assertNothingSent();
    }
}
