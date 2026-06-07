<?php

namespace Tests\Unit;

use App\Services\GitLabService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GitLabServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cache.stores.redis', [
            'driver' => 'array',
            'serialize' => false,
        ]);

        Cache::store('redis')->flush();
    }

    public function test_it_collects_unique_branches_and_skips_module_branches_that_exist_in_core(): void
    {
        config()->set('deployer.git_lab', [
            'user' => 'deployer',
            'token' => 'secret',
            'url' => 'gitlab.example.test',
            'repositories' => [
                'core' => 'evolutrix/ant-crm-core',
                'modules' => [
                    'evolutrix/modules/tasks',
                    'evolutrix/modules/automation',
                ],
            ],
        ]);

        Http::fake([
            'https://gitlab.example.test/api/v4/projects/evolutrix%2Fant-crm-core/repository/branches*' => Http::response([
                ['name' => 'develop'],
                ['name' => 'release/1.0.0'],
            ], 200, ['X-Next-Page' => '']),
            'https://gitlab.example.test/api/v4/projects/evolutrix%2Fmodules%2Ftasks/repository/branches*' => Http::response([
                ['name' => 'develop'],
                ['name' => 'feature/tasks-board'],
            ], 200, ['X-Next-Page' => '']),
            'https://gitlab.example.test/api/v4/projects/evolutrix%2Fmodules%2Fautomation/repository/branches*' => Http::response([
                ['name' => 'release/1.0.0'],
                ['name' => 'feature/automation-rules'],
            ], 200, ['X-Next-Page' => '']),
        ]);

        $branches = app(GitLabService::class)->branches();

        $this->assertSame([
            ['branch' => 'develop', 'module' => null],
            ['branch' => 'release/1.0.0', 'module' => null],
            ['branch' => 'feature/tasks-board', 'module' => 'tasks'],
            ['branch' => 'feature/automation-rules', 'module' => 'automation'],
        ], $branches->all());
    }

    public function test_it_loads_all_pages_from_gitlab_api(): void
    {
        config()->set('deployer.git_lab', [
            'user' => 'deployer',
            'token' => 'secret',
            'url' => 'https://gitlab.example.test',
            'repositories' => [
                'core' => 'evolutrix/ant-crm-core',
                'modules' => [],
            ],
        ]);

        Http::fakeSequence()
            ->push([
                ['name' => 'develop'],
            ], 200, ['X-Next-Page' => '2'])
            ->push([
                ['name' => 'release/1.0.0'],
            ], 200, ['X-Next-Page' => '']);

        $branches = app(GitLabService::class)->branches();

        $this->assertSame([
            ['branch' => 'develop', 'module' => null],
            ['branch' => 'release/1.0.0', 'module' => null],
        ], $branches->all());
    }

    public function test_it_uses_redis_cache_for_one_minute(): void
    {
        config()->set('deployer.git_lab', [
            'user' => 'deployer',
            'token' => 'secret',
            'url' => 'gitlab.example.test',
            'repositories' => [
                'core' => 'evolutrix/ant-crm-core',
                'modules' => [],
            ],
        ]);

        Http::fake([
            'https://gitlab.example.test/api/v4/projects/evolutrix%2Fant-crm-core/repository/branches*' => Http::response([
                ['name' => 'develop'],
            ], 200, ['X-Next-Page' => '']),
        ]);

        $service = app(GitLabService::class);

        $first = $service->branches();
        $second = $service->branches();

        $this->assertSame($first->all(), $second->all());
        Http::assertSentCount(1);
    }
}
