<?php

namespace Tests\Feature;

use App\Models\ClinicBranch;
use App\Models\EdgeNode;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsEdgeQueueContext;
use Tests\TestCase;

class BranchPcNoticeTest extends TestCase
{
    use BuildsEdgeQueueContext;
    use RefreshDatabase;

    private const BRANCH_IP = '36.80.10.20';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_staff_on_the_branch_wifi_are_pointed_to_the_branch_pc(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist] = $this->edgeQueueContext();
        $branch = $clinic->branches()->firstOrFail();
        $receptionist->branches()->sync([$branch->id]);
        $receptionist->refresh();
        $node = $this->reportingNode($branch);

        $this->actingAs($receptionist)->withServerVariables(['REMOTE_ADDR' => self::BRANCH_IP])->get(route('receptionist.dashboard'))
            ->assertSee('data-branch-pc-notice', false)
            ->assertSee('http://192.168.1.10');

        $this->withServerVariables(['REMOTE_ADDR' => '36.80.99.99'])->get(route('receptionist.dashboard'))->assertDontSee('data-branch-pc-notice', false);

        $node->forceFill(['last_seen_at' => now()->subHour()])->save();
        $this->withServerVariables(['REMOTE_ADDR' => self::BRANCH_IP])->get(route('receptionist.dashboard'))->assertDontSee('data-branch-pc-notice', false);
    }

    public function test_staff_of_another_branch_are_not_pointed_there(): void
    {
        ['clinic' => $clinic, 'receptionist' => $receptionist] = $this->edgeQueueContext();
        $this->reportingNode($clinic->branches()->firstOrFail());
        $receptionist->branches()->sync([ClinicBranch::factory()->for($clinic)->create()->id]);
        $receptionist->refresh();

        $this->actingAs($receptionist)->withServerVariables(['REMOTE_ADDR' => self::BRANCH_IP])->get(route('receptionist.dashboard'))
            ->assertDontSee('data-branch-pc-notice', false);
    }

    public function test_visitor_ip_comes_from_cloudflare_only_when_the_request_came_through_cloudflare(): void
    {
        ['clinic' => $clinic, 'admin' => $admin] = $this->edgeQueueContext();
        $this->reportingNode($clinic->branches()->firstOrFail());

        $this->actingAs($admin)->withServerVariables(['REMOTE_ADDR' => '172.64.10.1'])->withHeader('X-Forwarded-For', self::BRANCH_IP)
            ->get(route('admin.dashboard'))->assertSee('data-branch-pc-notice', false);

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->withHeader('X-Forwarded-For', self::BRANCH_IP)
            ->get(route('admin.dashboard'))->assertDontSee('data-branch-pc-notice', false);
    }

    public function test_branch_pc_offers_a_home_screen_icon_and_the_cloud_does_not(): void
    {
        ['receptionist' => $receptionist] = $this->edgeQueueContext();

        $this->actingAs($receptionist)->get(route('receptionist.dashboard'))
            ->assertDontSee('manifest-edge.webmanifest', false)
            ->assertDontSee('data-home-screen-tip', false);

        $this->enableEdgeMode();
        $this->get(route('receptionist.dashboard'))
            ->assertSee('manifest-edge.webmanifest', false)
            ->assertSee('data-home-screen-tip', false)
            ->assertDontSee('data-branch-pc-notice', false);
    }

    private function reportingNode(ClinicBranch $branch): EdgeNode
    {
        return EdgeNode::query()->create([
            'clinic_id' => $branch->clinic_id,
            'clinic_branch_id' => $branch->id,
            'name' => 'PC Cabang',
            'node_key' => 'edge_notice_node',
            'secret' => 'rahasia',
            'last_seen_at' => now(),
            'public_ip' => self::BRANCH_IP,
            'status' => ['lan_urls' => ['http://192.168.1.10']],
        ]);
    }
}
