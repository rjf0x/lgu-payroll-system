<?php

function withLocalDevelopmentLock(callable $operation): int
{
    if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
        throw new RuntimeException('Run local development commands as the regular checkout owner, without sudo.');
    }

    $lock = fopen(dirname(__DIR__).'/storage/app/private/local-development.lock', 'c');

    if ($lock === false) {
        throw new RuntimeException('Could not open the local development lock.');
    }

    try {
        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('A local setup, development session, or blockchain operation is already running in this checkout.');
        }

        return $operation();
    } finally {
        fclose($lock);
    }
}

function runLocalStep(array $command, string $step): void
{
    echo "\n{$step}\n";
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);

    if (! is_resource($process) || proc_close($process) !== 0) {
        throw new RuntimeException($step.' failed.');
    }
}

function requireLocalVersion(array $command, string $requirement, string $pattern): void
{
    $process = proc_open([...$command, '--version'], [STDIN, ['pipe', 'w'], STDERR], $pipes);
    if (! is_resource($process)) {
        throw new RuntimeException('Required tool: '.$requirement.'.');
    }

    $version = stream_get_contents($pipes[1]);
    fclose($pipes[1]);

    if (proc_close($process) !== 0 || preg_match($pattern, trim($version)) !== 1) {
        throw new RuntimeException('Required tool: '.$requirement.'.');
    }

    echo strtok(trim($version), "\n").PHP_EOL;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    return;
}

chdir(dirname(__DIR__));
umask(0077);

try {
    $action = $argv[1] ?? 'setup';
    $network = ['node', 'config/besu/network.mjs'];
    $artisan = [PHP_BINARY, 'artisan'];
    if (in_array($action, ['status', 'logs'], true)) {
        runLocalStep([...$network, $action, ...array_slice($argv, 2)], 'Blockchain '.$action);
        exit(0);
    }

    exit(withLocalDevelopmentLock(function () use ($action, $network, $artisan): int {
        if (PHP_VERSION_ID < 80500 || PHP_VERSION_ID >= 90000) {
            throw new RuntimeException('The local workflow requires PHP 8.5 or later in the PHP 8 series.');
        }

        if (in_array($action, ['setup', 'registry'], true)) {
            if (getenv('APP_ENV') !== false && getenv('APP_ENV') !== 'local') {
                throw new RuntimeException('The local installer requires APP_ENV=local.');
            }

            runLocalStep(['node', '-e', 'const [major, minor] = process.versions.node.split(".").map(Number); if (major < 22 || (major === 22 && minor < 16) || typeof require("node:sqlite").backup !== "function") process.exit(1)'], 'Check Node.js (22.16+ with SQLite)');

            if (is_file('.env')) {
                runLocalStep(['node', '-e', 'if (require("node:util").parseEnv(require("node:fs").readFileSync(".env", "utf8")).APP_ENV !== "local") process.exit(1)'],
                    'Check that the existing .env sets APP_ENV=local');
            }

            foreach (array_keys(getenv()) as $name) {
                if (str_starts_with($name, 'PAYROLL_REGISTRY_') || str_starts_with($name, 'BESU_BRIDGE_')) {
                    throw new RuntimeException('Remove exported registry or bridge configuration overrides before local provisioning.');
                }
            }
        }

        if ($action === 'setup') {
            $composer = getenv('COMPOSER_BINARY') ?: 'composer';
            $composerCommand = [...(is_file($composer) && ! preg_match('/\.(exe|bat|cmd)$/i', $composer) ? [PHP_BINARY] : []), $composer];
            requireLocalVersion($composerCommand, 'Composer 2', '/^Composer version 2\./m');
            $npm = PHP_OS_FAMILY === 'Windows' ? ['cmd.exe', '/d', '/c', 'npm'] : ['npm'];
            requireLocalVersion($npm, 'npm 9 or newer', '/^(?:9|[1-9][0-9]+)\./');
            runLocalStep([...$network, 'check'], 'Check Docker Engine and Compose');
            runLocalStep([...$composerCommand, 'install', '--no-interaction', '--prefer-dist'], 'Install locked PHP dependencies');

            if (! is_file('.env') && ! copy('.env.example', '.env')) {
                throw new RuntimeException('Could not create the local .env file.');
            }

            runLocalStep([...$artisan, 'config:clear', '--no-interaction'], 'Clear configuration cache');
            runLocalStep([...$artisan, 'app:install-local', 'check', '--no-interaction'], 'Check local application configuration');
            runLocalStep([...$artisan, 'app:install-local', 'database', '--no-interaction'], 'Prepare local database and application key');
            runLocalStep([...$npm, 'ci'], 'Install locked Node dependencies');
            runLocalStep([...$npm, 'run', 'build'], 'Build frontend assets');
        } elseif ($action === 'registry') {
            runLocalStep([...$artisan, 'config:clear', '--no-interaction'], 'Clear configuration cache');
            runLocalStep([...$artisan, 'app:install-local', 'check', '--no-interaction'], 'Check local application configuration');
        } elseif (in_array($action, ['start', 'stop', 'restart'], true)) {
            runLocalStep([...$network, $action], 'Blockchain '.$action);

            return 0;
        } else {
            throw new RuntimeException('Unknown local workflow command.');
        }

        runLocalStep([...$network, 'provision'], 'Provision QBFT and Web3Signer');
        runLocalStep(['node', 'config/besu/setup-registry.mjs', '--configure-local'], 'Deploy and authorize the versioned registry');
        runLocalStep([...$artisan, 'app:install-local', 'registry', '--no-interaction'], 'Configure local registry');
        runLocalStep([...$artisan, 'config:clear', '--no-interaction'], 'Clear configuration cache');
        runLocalStep(['node', 'config/deployment/local-services.mjs', 'validate', PHP_BINARY], 'Validate registry readiness through the bridge');
        if ($action === 'setup') {
            runLocalStep([...$artisan, 'deployment:check', '--no-interaction'], 'Validate application installation');
        }
        echo "\nInstallation ready. Run composer dev.\n";

        return 0;
    }));
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
}
