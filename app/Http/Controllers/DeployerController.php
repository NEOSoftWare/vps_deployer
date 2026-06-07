<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Deployer\ClearServerRequest;
use App\Http\Requests\Deployer\CreateRootRequest;
use App\Http\Requests\Deployer\DeployRequest;
use App\Http\Requests\Deployer\ServerLogRequest;
use App\Http\Resources\BranchResource;
use App\Http\Resources\ServerLogResource;
use App\Services\DeployerService;
use App\Services\GitLabService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class DeployerController extends Controller
{
    public function __construct(
        private readonly DeployerService $deployerService,
        private readonly GitLabService $gitLabService,
    ) {}

    public function index(Request $request): View
    {
        $activeServer = (int) ($request->integer('server') ?: config('deployer.servers.0', 1));

        try {
            $values = $this->gitLabService->branches()->values()->all();
        } catch (\Exception $exception) {
            $values = [['branch' => $exception->getMessage()]];
        }

        return view('dashboard', [
            'servers' => config('deployer.servers', []),
            'branches' => $values ?? null,
            'activeServer' => $activeServer,
            'activeServerLog' => $this->deployerService->log($activeServer),
        ]);
    }

    public function branches(): AnonymousResourceCollection
    {
        return BranchResource::collection($this->gitLabService->branches(ignoreCache: true));
    }

    public function log(ServerLogRequest $request): ServerLogResource
    {
        return new ServerLogResource(
            $this->deployerService->log($request->serverId()),
        );
    }

    public function deploy(DeployRequest $request): JsonResponse
    {
        return $this->logResponse(
            $this->deployerService->deploy($request->serverId(), $request->branch()),
            201,
        );
    }

    public function createRoot(CreateRootRequest $request): JsonResponse
    {
        return $this->logResponse(
            $this->deployerService->createRoot(
                $request->serverId(),
                $request->email(),
                $request->hasFillTestData(),
            ),
            201,
        );
    }

    public function clear(ClearServerRequest $request): JsonResponse
    {
        return $this->logResponse(
            $this->deployerService->clear($request->serverId()),
            201,
        );
    }

    public function unlock(ClearServerRequest $request): JsonResponse
    {
        return $this->logResponse(
            $this->deployerService->unlock($request->serverId()),
            201,
        );
    }

    private function logResponse(array $log, int $status = 200): JsonResponse
    {
        return (new ServerLogResource($log))->response()->setStatusCode($status);
    }
}
