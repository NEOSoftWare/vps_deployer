<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GitLabService
{
    /**
     * @return Collection<int, array{branch: string, module: ?string}>
     */
    public function branches(bool $ignoreCache = false): Collection
    {
        $cache = Cache::store('redis');
        $loadBranches = fn (): array => $this->loadBranches()->all();

        if ($ignoreCache) {
            $branches = $loadBranches();
            $cache->put($this->cacheKey(), $branches, now()->addMinutes(10));

            return collect($branches);
        }

        /** @var list<array{branch: string, module: ?string}> $branches */
        $branches = $cache->remember(
            $this->cacheKey(),
            now()->addMinute(),
            $loadBranches,
        );

        return collect($branches);
    }

    /**
     * @return Collection<int, array{branch: string, module: ?string}>
     */
    private function loadBranches(): Collection
    {
        $repositories = config('deployer.git_lab.repositories', []);
        $coreRepository = $repositories['core'] ?? null;

        if (! is_string($coreRepository) || $coreRepository === '') {
            throw new RuntimeException('Core repository is not configured.');
        }

        $coreBranches = $this->fetchProjectBranches($coreRepository)
            ->map(fn (string $branch): array => [
                'branch' => $branch,
                'module' => null,
            ])
            ->unique(fn (array $branch): string => $branch['branch'])
            ->values();

        $coreBranchNames = $coreBranches
            ->pluck('branch')
            ->all();

        $moduleBranches = collect($repositories['modules'] ?? [])
            ->filter(fn (mixed $repository): bool => is_string($repository) && $repository !== '')
            ->flatMap(function (string $repository) use ($coreBranchNames): Collection {
                $module = $this->extractModuleName($repository);

                return $this->fetchProjectBranches($repository)
                    ->reject(fn (string $branch): bool => in_array($branch, $coreBranchNames, true))
                    ->map(fn (string $branch): array => [
                        'branch' => $branch,
                        'module' => $module,
                    ]);
            })
            ->unique(fn (array $branch): string => "{$branch['module']}::{$branch['branch']}")
            ->values();

        return $coreBranches
            ->concat($moduleBranches)
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function fetchProjectBranches(string $repository): Collection
    {
        $page = 1;
        $branches = collect();

        do {
            $response = $this->request()
                ->get($this->projectBranchesEndpoint($repository), [
                    'per_page' => 100,
                    'page' => $page,
                ])
                ->throw();

            $branches = $branches->concat(
                collect($response->json())
                    ->pluck('name')
                    ->filter(fn (mixed $name): bool => is_string($name) && $name !== ''),
            );

            $nextPageHeader = trim((string) $response->header('X-Next-Page', ''));

            if ($nextPageHeader === '') {
                break;
            }

            $nextPage = (int) $nextPageHeader;

            if ($nextPage <= $page) {
                break;
            }

            $page = $nextPage;
        } while (true);

        return $branches->values();
    }

    private function request(): PendingRequest
    {
        $url = (string) config('deployer.git_lab.url');
        $token = (string) config('deployer.git_lab.token');

        $baseUrl = str_starts_with($url, 'http://') || str_starts_with($url, 'https://')
            ? $url
            : "https://{$url}";

        return Http::baseUrl(rtrim($baseUrl, '/'))
            ->acceptJson()
            ->withHeaders([
                'PRIVATE-TOKEN' => $token,
            ]);
    }

    private function projectBranchesEndpoint(string $repository): string
    {
        return '/api/v4/projects/'.rawurlencode($repository).'/repository/branches';
    }

    private function extractModuleName(string $repository): string
    {
        return (string) last(explode('/', $repository));
    }

    private function cacheKey(): string
    {
        return 'deployer:gitlab:branches:'.md5(json_encode([
            'url' => config('deployer.git_lab.url'),
            'repositories' => config('deployer.git_lab.repositories'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
