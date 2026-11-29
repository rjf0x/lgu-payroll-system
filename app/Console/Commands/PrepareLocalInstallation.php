<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Dotenv\Dotenv;
use Dotenv\Exception\InvalidFileException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[Signature('app:install-local {phase : check, database, or registry}')]
#[Description('Prepare the local database and configure the repository registry')]
class PrepareLocalInstallation extends Command
{
    public function handle(): int
    {
        $path = $this->laravel->environmentFilePath();

        try {
            if (! is_file($path) || ! $this->laravel->environment('local')
                || (Dotenv::parse(file_get_contents($path))['APP_ENV'] ?? null) !== 'local') {
                throw new RuntimeException('The local installer requires APP_ENV=local in both the environment file and Laravel.');
            }

            $phase = $this->argument('phase');

            if ($phase === 'database') {
                return $this->prepareDatabase();
            }

            if (! in_array($phase, ['check', 'registry'], true)) {
                throw new RuntimeException('Unknown local installation phase.');
            }

            $this->configureRegistry($path, $phase === 'registry');

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error($exception instanceof RuntimeException && ! $exception instanceof \PDOException
                && ! $exception instanceof InvalidFileException
                ? $exception->getMessage() : 'Local configuration failed. Check the environment and database settings.');

            return self::FAILURE;
        }
    }

    private function prepareDatabase(): int
    {
        if (blank(config('app.key')) && $this->call('key:generate') !== self::SUCCESS) {
            return self::FAILURE;
        }

        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === database_path('database.sqlite')
            && ! file_exists($connection->getDatabaseName())) {
            touch($connection->getDatabaseName());
        }

        try {
            $connection->getPdo();
        } catch (\Throwable) {
            throw new RuntimeException('Cannot connect to the configured database. Verify the local host, credentials, driver and database path.');
        }

        if ($this->call('migrate') !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (getenv('LGU_SETUP_SEED_DEMO') === '0') {
            $this->info('Demo seeding disabled for this installation.');

            return self::SUCCESS;
        }

        if (collect([
            'users', 'employees', 'payroll_runs', 'roles', 'departments', 'positions', 'employment_types',
            'earning_types', 'deduction_types', 'tax_brackets', 'contribution_rates', 'salary_schedules',
        ])->contains(fn (string $table): bool => DB::table($table)->exists())) {
            $this->info('Existing application data detected. Skipping demo seeding.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            if ($this->call('db:seed', ['--class' => DatabaseSeeder::class]) !== self::SUCCESS) {
                throw new RuntimeException('Local demo seeding failed.');
            }
        });
        $this->info('Seeded local demo data.');

        return self::SUCCESS;
    }

    private function configureRegistry(string $path, bool $apply): void
    {
        $contents = file_get_contents($path);
        $original = $contents;
        $current = Dotenv::parse($contents);
        $defaults = Dotenv::parse(file_get_contents(base_path('.env.example')));
        $generatedPath = storage_path('app/private/besu/laravel-registry.env');
        $generated = is_file($generatedPath) ? Dotenv::parse(file_get_contents($generatedPath)) : [];
        $keys = array_filter(array_keys($defaults), fn (string $key): bool => str_starts_with($key, 'PAYROLL_REGISTRY_')
            && ! preg_match('/_(OWNER|SECONDS)$/', $key));

        foreach ($keys as $key) {
            $value = $current[$key] ?? $defaults[$key];
            $target = $generated[$key] ?? null;
            if ($value !== $defaults[$key] && ($key === 'PAYROLL_REGISTRY_BRIDGE_TOKEN'
                ? $value !== $target : strcasecmp((string) $value, $target ?? '') !== 0)) {
                throw new RuntimeException('Existing registry configuration differs from the managed local target ('.$key.'). Preserve the original target and review the configuration.');
            }
            if (! $apply) {
                continue;
            }
            if ($target === null || preg_match('~^[a-zA-Z0-9_:/.-]+$~D', $target) !== 1) {
                throw new RuntimeException('Missing or invalid generated local registry configuration.');
            }
            $replacement = $key.'='.$target;
            $contents = preg_replace('/^'.$key.'=[^\r\n]*\r?$/m', $replacement, $contents, -1, $count);
            if ($count === 0) {
                $contents = rtrim($contents)."\n".$replacement."\n";
            }
        }

        if (! $apply) {
            return;
        }

        $updated = Dotenv::parse($contents);
        foreach ($current as $key => $value) {
            if (! in_array($key, $keys, true) && ($updated[$key] ?? null) !== $value) {
                throw new RuntimeException('Could not update the local registry without changing other environment settings.');
            }
        }
        foreach ($keys as $key) {
            if (($updated[$key] ?? null) !== $generated[$key]) {
                throw new RuntimeException('Could not safely update '.$key.'.');
            }
        }

        if ($contents === $original) {
            return;
        }

        $path = realpath($path);
        if ($path === false) {
            throw new RuntimeException('Could not resolve the local environment file.');
        }

        $temporary = tempnam(dirname($path), '.env.backup');
        if ($temporary === false) {
            throw new RuntimeException('Could not stage local environment changes.');
        }

        try {
            if (file_put_contents($temporary, $contents) !== strlen($contents) || ! rename($temporary, $path)) {
                throw new RuntimeException('Could not save local environment changes.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
