<?php

namespace Tests\Unit;

use App\Services\Deployer\RemoteCommandRunner;
use App\Services\Deployer\ServerLogReader;
use App\Services\DeployerService;
use Mockery;
use Tests\TestCase;

class DeployerServiceTest extends TestCase
{
    public function test_deploy_runs_rebuild_app_make_target_and_returns_log(): void
    {
        $payload = ['block' => false, 'unlock' => false, 'log' => 'done'];

        $runner = Mockery::mock(RemoteCommandRunner::class);
        $runner->shouldReceive('run')
            ->once()
            ->with(2, 'make rebuild-app 2 "develop"', Mockery::type('string'));

        $reader = Mockery::mock(ServerLogReader::class);
        $reader->shouldReceive('read')->once()->with(2)->andReturn($payload);

        $result = (new DeployerService($runner, $reader))->deploy(2, 'develop');

        $this->assertSame($payload, $result);
    }

    public function test_create_root_uses_test_data_target_when_requested(): void
    {
        $runner = Mockery::mock(RemoteCommandRunner::class);
        $runner->shouldReceive('run')
            ->once()
            ->with(3, 'make create-root-test-data 3 "root@example.com"', Mockery::type('string'));

        $reader = Mockery::mock(ServerLogReader::class);
        $reader->shouldReceive('read')->andReturn(['block' => false, 'unlock' => false, 'log' => '']);

        (new DeployerService($runner, $reader))->createRoot(3, 'root@example.com', true);
    }

    public function test_create_root_uses_plain_target_without_test_data(): void
    {
        $runner = Mockery::mock(RemoteCommandRunner::class);
        $runner->shouldReceive('run')
            ->once()
            ->with(3, 'make create-root 3 "root@example.com"', Mockery::type('string'));

        $reader = Mockery::mock(ServerLogReader::class);
        $reader->shouldReceive('read')->andReturn(['block' => false, 'unlock' => false, 'log' => '']);

        (new DeployerService($runner, $reader))->createRoot(3, 'root@example.com', false);
    }

    public function test_clear_runs_clear_db_make_target(): void
    {
        $runner = Mockery::mock(RemoteCommandRunner::class);
        $runner->shouldReceive('run')
            ->once()
            ->with(4, 'make clear-db 4', Mockery::type('string'));

        $reader = Mockery::mock(ServerLogReader::class);
        $reader->shouldReceive('read')->andReturn(['block' => false, 'unlock' => false, 'log' => '']);

        (new DeployerService($runner, $reader))->clear(4);
    }

    public function test_unlock_runs_without_lock_guard(): void
    {
        $runner = Mockery::mock(RemoteCommandRunner::class);
        $runner->shouldReceive('run')
            ->once()
            ->with(5, 'date', Mockery::type('string'), false);

        $reader = Mockery::mock(ServerLogReader::class);
        $reader->shouldReceive('read')->andReturn(['block' => false, 'unlock' => false, 'log' => '']);

        (new DeployerService($runner, $reader))->unlock(5);
    }
}
