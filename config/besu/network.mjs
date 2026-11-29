import { spawn, spawnSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';
import { protectPath, protectTree, runtimeUser } from './permissions.mjs';

export const root = fileURLToPath(new URL('../../', import.meta.url));
export const state = resolve(root, 'storage/app/private/besu');

function port(name, defaultPort) {
    const value = Number(process.env[name] ?? defaultPort);
    if (!Number.isInteger(value) || value < 1024 || value > 65535) {
        throw new Error(`Invalid local port in ${name}.`);
    }
    return value;
}

export const rpcUrl = `http://127.0.0.1:${port('LGU_BESU_RPC_PORT', 28545)}`;
export const signerUrl = `http://127.0.0.1:${port('LGU_BESU_SIGNER_PORT', 29000)}`;
export const bridgePort = port('LGU_BRIDGE_PORT', 3100);
const subnet = process.env.LGU_BESU_SUBNET_PREFIX || '172.29.74';
const composeFile = resolve(root, 'config/besu/compose.yaml');
const dockerEnv = { ...process.env,
    LGU_CONTAINER_USER: process.getuid?.() ? `${process.getuid()}:${process.getgid()}` : '1000:1000',
};
const composeArgs = ['compose', '--env-file', resolve(root, 'config/besu/compose.env'), '-f', composeFile];
const network = join(state, 'network');
const signerFile = join(state, 'signer/payroll.yaml');
const genesisFile = join(network, 'genesis.json');
const permissionsFile = join(network, 'permissions.toml');

function docker(args, capture = false, failure) {
    const result = spawnSync('docker', args, {
        cwd: root, env: dockerEnv, stdio: capture ? ['ignore', 'pipe', 'inherit'] : 'inherit',
        encoding: 'utf8', windowsHide: true, timeout: 600000,
    });
    if (result.status !== 0) {
        throw new Error(failure ?? `Docker ${args[0]} failed. Verify Docker Engine access and inspect the output above.`);
    }
    return result.stdout?.trim();
}

function checkComposeOwnership() {
    const containers = docker([...composeArgs, 'ps', '-aq'], true);
    if (!containers) return;

    const existing = docker(['inspect', '--format', '{{ index .Config.Labels "com.docker.compose.project.working_dir" }}',
        ...containers.split(/\s+/)], true);
    if (existing.split(/\r?\n/).some(directory => resolve(directory) !== dirname(composeFile))) {
        throw new Error('The Compose project name is already in use by another checkout. Select a distinct COMPOSE_PROJECT_NAME.');
    }
}

export function compose(...args) {
    checkComposeOwnership();
    return docker([...composeArgs, ...args]);
}

export function dockerCheck() {
    runtimeUser();
    protectPath(state, { directory: true, optional: true });
    const version = docker(['compose', 'version', '--short'], true);
    const [, major, minor] = version.match(/^v?(\d+)\.(\d+)\./) ?? [];
    if (!major || Number(major) < 2 || (Number(major) === 2 && Number(minor) < 20)) {
        throw new Error('Docker Compose 2.20 or newer is required.');
    }
    docker(['info', '--format', '{{.ServerVersion}}']);
}

const validators = ['validator1', 'validator2', 'validator3', 'validator4'];

function protectNetworkState() {
    protectPath(state, { directory: true, optional: true });
    for (const directory of ['network', 'signer', ...validators]) {
        protectTree(join(state, directory));
    }
}

function checkBindMounts() {
    const check = `
        for directory in "$@"; do
            if [ "$directory" = /data ]; then
                test -r /data && test -w /data && test -x /data ||
                    { echo "Cannot read, write, or traverse /data" >&2; exit 1; }
            else
                test -r "$directory" || { echo "Cannot read $directory" >&2; exit 1; }
            fi
        done
    `;
    // Reuse the resolved mounts without claiming the validators' static IPs.
    const { services } = JSON.parse(docker([...composeArgs, 'config', '--format', 'json'], true));
    for (const service of [...validators, 'signer']) {
        const { user, image, volumes } = services[service];
        const mounts = volumes.flatMap(({ source, target, read_only: readOnly }) => [
            '--mount', `type=bind,source=${source},target=${target}${readOnly ? ',readonly' : ''}`,
        ]);
        const paths = service === 'signer' ? ['/keys', '/keys/payroll.yaml']
            : ['/network/genesis.json', '/network/permissions.toml', '/data/key', '/data/static-nodes.json', '/data'];
        docker(['run', '--rm', '--network', 'none', '--user', user, ...mounts, '--entrypoint', '/bin/sh',
            image, '-ec', check, 'permission-check', ...paths], true,
            `Bind-mount permission preflight failed for ${service} as ${runtimeUser()}. Check Docker's local filesystem mapping and the ownership troubleshooting in README.md.`);
    }
}

function validatorFiles() {
    const metadata = join(state, 'registry-deployment.json');
    if (existsSync(metadata)) {
        const deployed = JSON.parse(readFileSync(metadata, 'utf8'));
        if (deployed.rpcUrl !== rpcUrl || deployed.signerUrl !== signerUrl) {
            throw new Error('Restore the local RPC and signer ports used for the original registry deployment.');
        }
    }

    if (!existsSync(genesisFile) || !existsSync(signerFile)) {
        throw new Error('Local blockchain inputs are missing. Run composer setup or review the existing state.');
    }

    const directories = readdirSync(join(network, 'keys'), { withFileTypes: true })
        .filter(entry => entry.isDirectory()).map(entry => entry.name).sort();
    if (directories.length !== 4 || !/^(\d{1,3}\.){2}\d{1,3}$/.test(subnet)
        || subnet.split('.').some(value => Number(value) > 255)) {
        throw new Error('Expected four validator keys and a valid IPv4 subnet prefix.');
    }

    const enodes = directories.map((directory, index) => {
        const publicKey = readFileSync(join(network, 'keys', directory, 'key.pub'), 'utf8').trim().replace(/^0x/, '');
        if (!/^[0-9a-f]{128}$/i.test(publicKey)) {
            throw new Error('The generated validator public key is invalid.');
        }
        return `enode://${publicKey}@${subnet}.${index + 11}:30303`;
    });
    const allowlist = `nodes-allowlist=[${enodes.map(enode => JSON.stringify(enode)).join(',')}]\n`;
    const initialized = existsSync(permissionsFile);

    function preserve(path, value, matches) {
        if (existsSync(path)) {
            if (!matches(readFileSync(path, 'utf8'))) {
                throw new Error('Existing validator configuration differs from the local network. Preserve it and review the subnet and validator identities.');
            }
        } else if (initialized) {
            throw new Error('An initialized validator file is missing. Restore it from the original network state.');
        } else {
            writeFileSync(path, value, { flag: 'wx', mode: 0o600 });
        }
    }

    for (const [index, directory] of directories.entries()) {
        const destination = join(state, `validator${index + 1}`);
        mkdirSync(destination, { recursive: true, mode: 0o700 });
        const privateKey = readFileSync(join(network, 'keys', directory, 'key'), 'utf8').trim();
        preserve(join(destination, 'key'), privateKey, value => value.trim() === privateKey);
        preserve(join(destination, 'static-nodes.json'), JSON.stringify(enodes, null, 2) + '\n',
            value => JSON.stringify(JSON.parse(value.trimStart())) === JSON.stringify(enodes));
    }
    preserve(permissionsFile, allowlist, value => value.trimStart().replace(/\s/g, '') === allowlist.trim());
}

async function generate() {
    runtimeUser();
    protectNetworkState();
    mkdirSync(state, { recursive: true, mode: 0o700 });
    const priorChain = readdirSync(state).some(name => /^(network|validator[1-4]|contract|deployment\.json|registry-deployment|bridge\.|laravel-registry\.env)/.test(name));
    if (!existsSync(signerFile) && (priorChain || existsSync(join(state, 'signer')))) {
        throw new Error('Existing blockchain state has no signer configuration. Restore the original signer before continuing.');
    }
    if (!existsSync(genesisFile) && priorChain) {
        throw new Error('Existing or incomplete blockchain state has no genesis. Restore the original network before continuing.');
    }
    if (!existsSync(signerFile)) {
        const { Wallet } = await import('ethers');
        mkdirSync(join(state, 'signer'), { mode: 0o700 });
        writeFileSync(signerFile, `type: file-raw\nkeyType: SECP256K1\nprivateKey: '${Wallet.createRandom().privateKey.slice(2)}'\n`,
            { flag: 'wx', mode: 0o600 });
    }
    if (!existsSync(genesisFile)) {
        docker(['run', '--rm', '--network', 'none', '--user', dockerEnv.LGU_CONTAINER_USER, '--entrypoint', '/bin/sh',
            '--mount', `type=bind,source=${resolve(root, 'config/besu')},target=/input,readonly`,
            '--mount', `type=bind,source=${state},target=/state`, 'hyperledger/besu:26.10.2',
            '-ec', 'test -r /input/qbft.json && test -w /state && test -x /state || { echo "Cannot access the QBFT template or write to the Besu state directory" >&2; exit 1; }; umask 077; exec /opt/besu/bin/besu "$@"',
            'besu', 'operator', 'generate-blockchain-config', '--config-file=/input/qbft.json', '--to=/state/network',
            '--private-key-file-name=key']);
    }
    validatorFiles();
}

export async function rpc(url, method, params = []) {
    const response = await fetch(url, { method: 'POST', headers: { 'content-type': 'application/json' },
        body: JSON.stringify({ jsonrpc: '2.0', id: 1, method, params }), signal: AbortSignal.timeout(2000) });
    const body = await response.json();
    if (!response.ok || body.jsonrpc !== '2.0' || body.id !== 1 || body.error || body.result === undefined) {
        throw new Error(`RPC ${method} is unavailable.`);
    }
    return body.result;
}

function preflightNetwork() {
    runtimeUser();
    checkComposeOwnership();
    protectNetworkState();
    validatorFiles();
    checkBindMounts();

    const key = readFileSync(signerFile, 'utf8').match(/^privateKey:\s*['"]?(?:0x)?([a-fA-F0-9]{64})['"]?\s*$/m)?.[1];
    if (!key) {
        throw new Error('The local signer file does not contain a recognized raw key.');
    }
    return key;
}

export async function startNetwork(stopping = () => false, onStarting = () => {}, restart = false) {
    const key = preflightNetwork();
    if (stopping()) return;
    const { Wallet } = await import('ethers');
    const signer = new Wallet(`0x${key}`).address.toLowerCase();
    if (stopping()) return;
    onStarting();
    if (restart) compose('stop');
    compose('up', '-d');
    let firstBlock;
    const expires = Date.now() + 120000;
    while (Date.now() < expires && !stopping()) {
        try {
            const [chain, accounts, validators, peers, height] = await Promise.all([
                rpc(rpcUrl, 'eth_chainId'), rpc(signerUrl, 'eth_accounts'),
                rpc(rpcUrl, 'qbft_getValidatorsByBlockNumber', ['latest']), rpc(rpcUrl, 'net_peerCount'), rpc(rpcUrl, 'eth_blockNumber'),
            ]);
            if (BigInt(chain) === 1337n && accounts.length === 1 && accounts[0].toLowerCase() === signer
                && validators.length === 4 && BigInt(peers) === 3n) {
                firstBlock ??= BigInt(height);
                if (BigInt(height) > firstBlock) {
                    console.log('QBFT chain 1337 is producing blocks with four validators and the expected signer.');
                    return;
                }
            }
        } catch {
            // Containers can accept connections before Besu has joined the network.
        }
        await delay(1000);
    }
    if (!stopping()) {
        throw new Error('QBFT readiness timed out. Run composer blockchain:status and composer blockchain:logs.');
    }
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
    try {
        switch (process.argv[2]) {
        case 'check': dockerCheck(); break;
        case 'provision': dockerCheck(); checkComposeOwnership(); await generate(); await startNetwork(); break;
        case 'start': await startNetwork(); break;
        case 'stop': compose('stop'); break;
        case 'restart': await startNetwork(undefined, undefined, true); break;
        case 'status': compose('ps', '-a'); break;
        case 'logs': {
            checkComposeOwnership();
            const child = spawn('docker', [...composeArgs, 'logs', '--tail', '100', ...process.argv.slice(3)], {
                cwd: root, env: dockerEnv, stdio: 'inherit', windowsHide: true,
            });
            child.on('error', () => { console.error('Could not start Docker Compose logs.'); process.exitCode = 1; });
            child.on('exit', code => { process.exitCode = code ?? 1; });
            break;
        }
        default: throw new Error('Unknown blockchain command.');
        }
    } catch (error) {
        console.error(error.message);
        process.exitCode = 1;
    }
}
