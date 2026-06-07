<?php

declare(strict_types=1);

namespace App\Services\Deployer;

use Illuminate\Support\Facades\Log;

class RemoteCommandRunner
{
    public function run(int $server, string $cmd, string $successMessage, bool $hasLock = true): void
    {
        $workDir = '/home/deployer/vps/tenant';
        $lockFile = "server{$server}.lock";
        $logFile = "log{$server}.txt";

        $bg = 'cd '.escapeshellarg($workDir)
            .' && truncate -s 0 '.escapeshellarg($logFile)
            .' && echo START '
            .' && '.$cmd
            .' && echo '.escapeshellarg($successMessage)
            .' && rm '.escapeshellarg($lockFile);

        $remoteCommand =
            'cd '.escapeshellarg($workDir)
            .($hasLock ? ' && [ ! -f '.escapeshellarg($lockFile).' ]' : '')
            .' && touch '.escapeshellarg($lockFile)
            .' && sh -c '.escapeshellarg(
                'nohup sh -c '.escapeshellarg($bg)
                .' >> '.escapeshellarg($logFile).' 2>&1 < /dev/null &'
            );

        $sshCommand =
            'nohup ssh -i ~/.ssh/id_rsa -o StrictHostKeyChecking=no '
            .config('deployer.vps_host').' '
            .escapeshellarg($remoteCommand);

        Log::info($sshCommand);
        $output = [];
        $code = null;
        exec($sshCommand.' 2>&1', $output, $code);

        Log::info('SSH exit code: '.$code);
        Log::info("SSH output:\n".implode("\n", $output));

        usleep(500);
    }
}
