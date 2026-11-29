import { spawn, spawnSync } from 'node:child_process';
import { createServer } from 'node:net';
import { existsSync, readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { parseEnv } from 'node:util';
import { setTimeout as delay } from 'node:timers/promises';
import { bridgePort, compose, root, startNetwork, state } from '../besu/network.mjs';

const [action, php, registry, queue] = process.argv.slice(2);
const windows = process.platform === 'win32';
if (!windows) process.umask(0o077);
const children = [];
let stopping = false;
let networkOwned = false;
let failed = false;
const stop = () => { stopping = true; };
process.on('SIGINT', stop);
process.on('SIGTERM', stop);

function start(name, command, args, env = process.env) {
    const child = spawn(command, args, { cwd: root, env, stdio: ['ignore', 'pipe', 'pipe'],
        detached: !windows, windowsHide: true });
    const exited = new Promise(resolveExit => {
        child.once('exit', (code, signal) => resolveExit(code ?? signal));
        child.once('error', () => resolveExit('could not start'));
    });
    for (const stream of [child.stdout, child.stderr]) {
        stream.setEncoding('utf8');
        let pending = '';
        stream.on('data', chunk => {
            const lines = (pending + chunk).split('\n');
            pending = lines.pop();
            for (const line of lines) {
                console.log(`[${name}] ${line.trimEnd()}`);
            }
        });
        stream.on('end', () => { if (pending) console.log(`[${name}] ${pending}`); });
    }
    const service = { child, exited, name };
    children.push(service);
    exited.then(result => {
        if (!stopping) {
            console.error(`[${name}] exited (${result}). Shutting down the session.`);
            failed = true;
            stop();
        }
    });
    return service;
}

function artisan(name, ...args) {
    return start(name, php, ['artisan', ...args, '--no-interaction']);
}

async function stopService({ child, exited }, timeout) {
    if (!child.pid) return;
    function signal(name) {
        if (windows) {
            if (child.exitCode === null && child.signalCode === null) {
                spawnSync('taskkill', ['/PID', String(child.pid), '/T', ...name === 'SIGKILL' ? ['/F'] : []],
                    { stdio: 'ignore', windowsHide: true });
            }
        } else {
            try {
                process.kill(-child.pid, name);
            } catch (error) {
                if (error.code !== 'ESRCH') throw error;
            }
        }
    }
    signal('SIGTERM');
    const elapsed = new AbortController();
    try {
        const graceful = await Promise.race([
            exited.then(() => true),
            delay(timeout, false, { signal: elapsed.signal }),
        ]);
        if (!graceful) {
            signal('SIGKILL');
            await exited;
        }
    } finally {
        elapsed.abort();
    }
}

async function requireFreePort(port) {
    const listener = createServer();
    await new Promise((ready, reject) => {
        listener.once('error', () => reject(new Error(`Loopback port ${port} is occupied or unavailable.`)));
        listener.listen(port, '127.0.0.1', ready);
    });
    await new Promise(done => listener.close(done));
}

async function waitFor(check, failure, seconds = 30) {
    const deadline = Date.now() + seconds * 1000;
    while (!stopping && Date.now() < deadline) {
        if (await check()) return;
        await delay(750);
    }
    if (!stopping) throw new Error(failure());
}

async function startBridge() {
    const bridgeFile = resolve(state, 'bridge.env');
    if (!existsSync(bridgeFile)) {
        throw new Error('Missing local bridge configuration. Run composer setup.');
    }
    const local = parseEnv(readFileSync(bridgeFile, 'utf8'));
    if (Number(local.BESU_BRIDGE_PORT ?? 3100) !== bridgePort) {
        throw new Error('Restore the local bridge port used during registry setup.');
    }
    await requireFreePort(bridgePort);
    const environment = Object.fromEntries(Object.entries(process.env).filter(([name]) => !name.startsWith('BESU_BRIDGE_')));
    const bridge = start('bridge', process.execPath, [`--env-file=${bridgeFile}`, 'config/besu/bridge.mjs'], environment);
    let diagnostics = '';
    await waitFor(async () => {
        const result = await new Promise(resolveResult => {
            const child = spawn(php, ['artisan', 'blockchain:readiness', '--startup', '--json', '--no-interaction'],
                { cwd: root, stdio: ['ignore', 'pipe', 'ignore'], windowsHide: true, timeout: 12000 });
            let output = '';
            child.stdout.on('data', chunk => { output += chunk; });
            child.once('error', () => resolveResult({ code: 1, output: '' }));
            child.once('close', code => resolveResult({ code, output }));
        });
        diagnostics = result.output.trim();
        if (result.code === 0 && !stopping) {
            console.log(`[readiness] ${diagnostics}`);
            return true;
        }
        return false;
    }, () => `Registry readiness timed out. ${diagnostics}`, 60);
    return bridge;
}

async function waitForHttp(port, path) {
    const url = `http://127.0.0.1:${port}${path}`;
    await waitFor(async () => {
        try {
            const response = await fetch(url, { redirect: 'manual', signal: AbortSignal.timeout(2000) });
            await response.body?.cancel();
            return response.status >= 200 && response.status < 400;
        } catch {
            return false;
        }
    }, () => `The development HTTP service at ${url} did not become ready.`);
}

try {
    if (action === 'validate') {
        await startBridge();
    } else if (action === 'dev') {
        await requireFreePort(8000);
        await requireFreePort(5173);
        if (!stopping && registry === 'registry') {
            // This session owns the local Compose stack, including a stack left up by setup.
            await startNetwork(() => stopping, () => { networkOwned = true; });
            if (!stopping) await startBridge();
        }
        if (!stopping) {
            artisan('laravel', 'serve', '--host=127.0.0.1', '--port=8000', '--tries=1', '--no-reload');
            start('vite', process.execPath, ['node_modules/vite/bin/vite.js', '--host=127.0.0.1', '--port=5173', '--strictPort']);
            await Promise.all([waitForHttp(8000, '/up'), waitForHttp(5173, '/@vite/client')]);
        }
        if (!stopping) {
            if (registry === 'registry') {
                artisan('blockchain', 'queue:work', queue, '--queue=blockchain', '--timeout=60', '--tries=3');
            }
            if (queue && !['sync', 'deferred', 'background', 'null'].includes(queue)) {
                artisan('reports', 'queue:work', queue, '--queue=reports,default', '--timeout=60', '--tries=3');
            }
            artisan('scheduler', 'schedule:work');
            console.log('Development services ready. Press Ctrl+C to stop.');
            while (!stopping) await delay(250);
        }
    } else {
        throw new Error('Unknown local service command.');
    }
} catch (error) {
    console.error(error.message);
    failed = true;
} finally {
    stop();
    // Drain the workers and scheduler before stopping the bridge and chain.
    try {
        await Promise.all(children.filter(service => service.name !== 'bridge').map(service => stopService(service, 65000)));
        await Promise.all(children.filter(service => service.name === 'bridge').map(service => stopService(service, 15000)));
        if (networkOwned) compose('stop');
    } catch (error) {
        console.error(error.message);
        failed = true;
    }
    if (failed) process.exitCode = 1;
}
