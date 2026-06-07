<?php

declare(strict_types=1);

namespace App\Services\Deployer;

use Illuminate\Support\Carbon;

class ServerLogReader
{
    /**
     * @return array{block: bool, unlock: bool, log: string}
     */
    public function read(int $server): array
    {
        $fileLock = "/tenant/server{$server}.lock";
        $fileLog = "/tenant/log{$server}.txt";

        return [
            'block' => file_exists($fileLock),
            'unlock' => file_exists($fileLock) ? Carbon::createFromTimestamp(filemtime($fileLock), now()->getTimezone())->lt(now()->addMinutes(-2)) : false,
            'log' => file_exists($fileLog) ? file_get_contents($fileLog) : '',
        ];
    }
}
