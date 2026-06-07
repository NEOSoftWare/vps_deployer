<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Deployer\RemoteCommandRunner;
use App\Services\Deployer\ServerLogReader;
use Illuminate\Support\Facades\Log;

class DeployerService
{
    public function __construct(
        private readonly RemoteCommandRunner $runner,
        private readonly ServerLogReader $logReader,
    ) {}

    /**
     * @return array{block: bool, unlock: bool, log: string}
     */
    public function deploy(int $server, string $branch): array
    {
        Log::info('Deploy requested.', [
            'server' => $server,
            'branch' => $branch,
        ]);

        $this->runner->run($server, "make rebuild-app {$server} \"$branch\"", 'Успешно собрано!');

        return $this->log($server);
    }

    /**
     * @return array{block: bool, unlock: bool, log: string}
     */
    public function createRoot(int $server, string $email, bool $hasFillTestData): array
    {
        Log::info('Create root requested.', [
            'server' => $server,
            'email' => $email,
            'has_fill_test_data' => $hasFillTestData,
        ]);

        $cmd = $hasFillTestData ? 'create-root-test-data' : 'create-root';

        $this->runner->run($server, "make {$cmd} {$server} \"$email\"", 'Пользователь успешно создан. Запишите пароль!');

        return $this->log($server);
    }

    /**
     * @return array{block: bool, unlock: bool, log: string}
     */
    public function clear(int $server): array
    {
        Log::info('Clear requested.', [
            'server' => $server,
        ]);

        $this->runner->run($server, "make clear-db {$server}", 'База очищена. Создайте Root пользователя.');

        return $this->log($server);
    }

    /**
     * @return array{block: bool, unlock: bool, log: string}
     */
    public function unlock(int $server): array
    {
        Log::info('Unlock requested.', [
            'server' => $server,
        ]);

        $this->runner->run($server, 'date', 'Lock удален', false);

        return $this->log($server);
    }

    /**
     * @return array{block: bool, unlock: bool, log: string}
     */
    public function log(int $server): array
    {
        return $this->logReader->read($server);
    }
}
