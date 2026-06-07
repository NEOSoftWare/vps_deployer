<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DeployerService;
use App\Services\GitLabService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class DeployerControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_page_renders_for_authenticated_user(): void
    {
        $this->mockGitLabBranches();
        $this->mockDeployerService();

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Управление серверами');
        $response->assertSee('tenant1.vps');
        $response->assertSee('tenant4.vps');
        $response->assertSee('Консоль деплоя');
        $response->assertSee('Boot sequence started');
    }

    public function test_branches_returns_mocked_resource_collection(): void
    {
        $this->mockGitLabBranches();
        $this->mockDeployerService();

        $response = $this->actingAs(User::factory()->create())->getJson(route('deployer.branches'));

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => ['branch', 'module'],
            ],
        ]);
        $response->assertJsonFragment([
            'branch' => 'develop',
            'module' => null,
        ]);
        $response->assertJsonFragment([
            'branch' => 'develop',
            'module' => 'tasks',
        ]);
    }

    public function test_deploy_logs_request_and_returns_created(): void
    {
        $this->mockGitLabBranches();
        $this->mockDeployerService();

        $response = $this->actingAs(User::factory()->create())->postJson(route('deployer.deploy'), [
            'server' => 2,
            'branch' => 'develop',
        ]);

        $response->assertCreated();
        $response->assertJson([
            'data' => [
                'block' => false,
                'unlock' => false,
                'log' => "[server:2] Boot sequence started\n[server:2] Pulling branch metadata\n[server:2] Preparing shared resources\n[server:2] Waiting for next command",
            ],
        ]);
    }

    public function test_create_root_logs_request_and_returns_created(): void
    {
        $this->mockGitLabBranches();
        $this->mockDeployerService();

        $response = $this->actingAs(User::factory()->create())->postJson(route('deployer.create-root'), [
            'server' => 3,
            'email' => 'root@example.com',
            'has_fill_test_data' => true,
        ]);

        $response->assertCreated();
        $response->assertJson([
            'data' => [
                'block' => true,
                'unlock' => true,
                'log' => "[server:3] Boot sequence started\n[server:3] Pulling branch metadata\n[server:3] Preparing shared resources\n[server:3] Waiting for next command",
            ],
        ]);
    }

    public function test_clear_logs_request_and_returns_created(): void
    {
        $this->mockGitLabBranches();
        $this->mockDeployerService();

        $response = $this->actingAs(User::factory()->create())->postJson(route('deployer.clear'), [
            'server' => 4,
        ]);

        $response->assertCreated();
        $response->assertJson([
            'data' => [
                'block' => false,
                'unlock' => false,
                'log' => "[server:4] Boot sequence started\n[server:4] Pulling branch metadata\n[server:4] Preparing shared resources\n[server:4] Waiting for next command",
            ],
        ]);
    }

    public function test_log_returns_mocked_server_payload(): void
    {
        $this->mockGitLabBranches();
        $this->mockDeployerService();

        $response = $this->actingAs(User::factory()->create())->getJson(route('deployer.log', [
            'server' => 3,
        ]));

        $response->assertOk();
        $response->assertExactJson([
            'data' => [
                'block' => true,
                'unlock' => true,
                'log' => "[server:3] Boot sequence started\n[server:3] Pulling branch metadata\n[server:3] Preparing shared resources\n[server:3] Waiting for next command",
            ],
        ]);
    }

    public function test_unlock_returns_current_server_payload(): void
    {
        $this->mockGitLabBranches();
        $this->mockDeployerService();

        $response = $this->actingAs(User::factory()->create())->postJson(route('deployer.unlock'), [
            'server' => 3,
        ]);

        $response->assertCreated();
        $response->assertJson([
            'data' => [
                'block' => true,
                'unlock' => true,
                'log' => "[server:3] Boot sequence started\n[server:3] Pulling branch metadata\n[server:3] Preparing shared resources\n[server:3] Waiting for next command",
            ],
        ]);
    }

    private function mockGitLabBranches(): void
    {
        $service = Mockery::mock(GitLabService::class);
        $service->shouldReceive('branches')
            ->andReturn(collect([
                ['branch' => 'develop', 'module' => null],
                ['branch' => 'develop', 'module' => 'tasks'],
                ['branch' => 'release/2.8.0', 'module' => null],
            ]));

        $this->app->instance(GitLabService::class, $service);
    }

    private function mockDeployerService(): void
    {
        $service = Mockery::mock(DeployerService::class);
        $payloadFor = static fn (int $server): array => [
            'block' => $server === 3,
            'unlock' => $server === 3,
            'log' => "[server:{$server}] Boot sequence started\n[server:{$server}] Pulling branch metadata\n[server:{$server}] Preparing shared resources\n[server:{$server}] Waiting for next command",
        ];

        $service->shouldReceive('log')
            ->andReturnUsing($payloadFor);
        $service->shouldReceive('deploy')
            ->andReturnUsing(fn (int $server, string $branch): array => $payloadFor($server));
        $service->shouldReceive('createRoot')
            ->andReturnUsing(fn (int $server, string $email, bool $hasFillTestData): array => $payloadFor($server));
        $service->shouldReceive('clear')
            ->andReturnUsing(fn (int $server): array => $payloadFor($server));
        $service->shouldReceive('unlock')
            ->andReturnUsing(fn (int $server): array => $payloadFor($server));

        $this->app->instance(DeployerService::class, $service);
    }
}
