<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\DevCommand;
use Illuminate\Support\NodePackageManager;
use RuntimeException;
use Symfony\Component\Process\Process;

class RunDevelopmentServices extends DevCommand
{
    protected $signature = 'dev';

    protected $description = 'Start the local payroll application and its development services';

    public function handle(NodePackageManager $packageManager): int
    {
        if (! $this->laravel->environment('local')) {
            $this->error('Development services require APP_ENV=local.');

            return self::FAILURE;
        }

        require_once base_path('bootstrap/local-installation.php');

        try {
            return withLocalDevelopmentLock(function (): int {
                $process = new Process(['node', 'config/deployment/local-services.mjs', 'dev', PHP_BINARY,
                    config('blockchain.registry.enabled') ? 'registry' : 'application',
                    (string) config('queue.default')], base_path(), timeout: null);
                $process->start(fn ($type, $output) => $this->output->write($output));

                if (function_exists('pcntl_signal')) {
                    $this->trap([SIGINT, SIGTERM], function () use ($process): void {
                        if ($process->isRunning()) {
                            $process->signal(SIGTERM);
                        }
                    });
                }

                try {
                    return $process->wait();
                } finally {
                    $this->untrap();
                }
            });
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
