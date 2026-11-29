import { execFileSync } from 'node:child_process';
import { chmodSync, existsSync, mkdirSync, readFileSync, renameSync, writeFileSync } from 'node:fs';
import { randomBytes } from 'node:crypto';
import { parseEnv } from 'node:util';
import { resolve } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { Contract, FetchRequest, Interface, JsonRpcProvider, Transaction, getAddress, getCreateAddress, keccak256, toQuantity } from 'ethers';
import { RegistryStore } from '../../app/Services/Blockchain/RegistryStore.mjs';

import { runtimeUser } from './permissions.mjs';
import { bridgePort, root, rpcUrl, signerUrl, state } from './network.mjs';

// Development-only bootstrap. Production deployments require a separately managed administrator.
const containerUser = runtimeUser();
const deploymentJournal = resolve(state, 'registry-deployment.sqlite');
const metadataFile = resolve(state, 'registry-deployment.json');
if (existsSync(metadataFile) && !existsSync(deploymentJournal)) {
    throw new Error('Existing registry deployment metadata requires its original deployment journal.');
}
const artifacts = resolve(state, 'registry-contract');
mkdirSync(artifacts, { recursive: true, mode: 0o700 });
const user = process.platform === 'win32' ? [] : ['--user', containerUser];
execFileSync('docker', ['run', '--rm', '--network', 'none', ...user, '--mount', `type=bind,source=${resolve(root, 'app/Services/Blockchain')},target=/source,readonly`,
    '--mount', `type=bind,source=${artifacts},target=/output`, 'ethereum/solc:0.8.30', '--base-path', '/source',
    '--evm-version', 'london', '--optimize', '--bin', '--abi', '--overwrite', '-o', '/output',
    '/source/PayrollIntegrityRegistry.sol'], { stdio: 'inherit', windowsHide: true });
const bytecode = `0x${readFileSync(resolve(artifacts, 'PayrollIntegrityRegistry.bin'), 'utf8').trim()}`;
const abi = JSON.parse(readFileSync(resolve(artifacts, 'PayrollIntegrityRegistry.abi'), 'utf8'));
function provider(url) {
    const request = new FetchRequest(url);
    request.timeout = 10000;
    return new JsonRpcProvider(request, undefined, { cacheTimeout: -1, batchMaxCount: 1 });
}
const rpc = provider(rpcUrl);
const signer = provider(signerUrl);
let store;
try {
    const chain = await rpc.send('eth_chainId', []);
    const genesis = await rpc.getBlock(0);
    const latest = await rpc.getBlock('latest');
    const validators = await rpc.send('qbft_getValidatorsByBlockNumber', ['latest']);
    const accounts = await signer.send('eth_accounts', []);
    if (BigInt(chain) !== 1337n || latest.baseFeePerGas !== 0n || validators.length !== 4 || accounts.length !== 1) {
        throw new Error('Expected the repository local zero-fee chain 1337, four QBFT validators and one signer.');
    }
    const administrator = getAddress(accounts[0]);
    store = new RegistryStore(deploymentJournal, {
        chainId: '1337', genesisHash: genesis.hash, administrator, creationHash: keccak256(bytecode),
    });

    async function sendOperation(key, to, data) {
        let operation = store.get(key);
        if (!operation) {
            const nonce = Math.max(await rpc.getTransactionCount(administrator, 'pending'),
                ...store.all().map(row => row.nonce + 1));
            const gas = await rpc.estimateGas({ from: administrator, to, data });
            const envelope = { from: administrator, data, nonce: toQuantity(nonce), chainId: '0x539', gasPrice: '0x0',
                gas: toQuantity(gas * 12n / 10n), value: '0x0', ...(to ? { to } : {}) };
            operation = { idempotency_key: key, nonce, envelope };
            store.save(operation);
        }
        if (!operation.raw_transaction) {
            const raw = await signer.send('eth_signTransaction', [operation.envelope]);
            const parsed = Transaction.from(raw);
            if (!parsed.isSigned() || parsed.from !== administrator || parsed.to !== to || parsed.chainId !== 1337n
                || parsed.nonce !== operation.nonce || parsed.data !== data || parsed.value !== 0n || parsed.type !== 0
                || parsed.gasPrice !== 0n || parsed.gasLimit !== BigInt(operation.envelope.gas)) {
                throw new Error('Signer response does not match the deployment operation.');
            }
            operation.raw_transaction = raw;
            operation.transaction_hash = parsed.hash;
            store.save(operation);
        }
        let receipt = await rpc.getTransactionReceipt(operation.transaction_hash);
        if (!receipt) {
            try {
                const submitted = await rpc.send('eth_sendRawTransaction', [operation.raw_transaction]);
                if (submitted !== operation.transaction_hash) {
                    throw new Error('Unexpected transaction hash.');
                }
            } catch {
                if (!await rpc.getTransaction(operation.transaction_hash) && !await rpc.getTransactionReceipt(operation.transaction_hash)) {
                    throw new Error('Submission is ambiguous. The signed operation is saved; rerun to reconcile it.');
                }
            }
            for (let attempt = 0; attempt < 40; attempt++) {
                receipt = await rpc.getTransactionReceipt(operation.transaction_hash);
                if (receipt) {
                    break;
                }
                await delay(500);
            }
        }
        if (!receipt || receipt.status !== 1 || (await rpc.getBlock(receipt.blockNumber))?.hash !== receipt.blockHash) {
            throw new Error('Operation is pending, reverted, or not canonical. Preserve the journal and inspect before retrying.');
        }
        return { operation, receipt };
    }

    const deployment = await sendOperation('deploy-registry-v1', null, bytecode);
    const contractAddress = getCreateAddress({ from: administrator, nonce: deployment.operation.nonce });
    if (deployment.receipt.contractAddress !== contractAddress) {
        throw new Error('Unexpected deployed registry address.');
    }
    const contract = new Contract(contractAddress, abi, rpc);
    if (await contract.administrator() !== administrator) {
        throw new Error('The registry administrator is not the local signer.');
    }
    const permission = new Interface(abi).encodeFunctionData('setRegistrar', ['lgu-pilot', administrator, true]);
    await sendOperation('authorize-lgu-pilot', contractAddress, permission);
    if (!await contract.isRegistrar('lgu-pilot', administrator)) {
        throw new Error('Pilot registrar permission was not recorded.');
    }
    const metadata = { rpcUrl, signerUrl, chainId: '1337', genesisHash: genesis.hash.toLowerCase(),
        contractAddress, codeHash: keccak256(await rpc.getCode(contractAddress)), signerAddress: administrator,
        deploymentBlock: deployment.receipt.blockNumber, gasPrice: '0', organizationId: 'lgu-pilot',
        validatorCount: validators.length, deploymentTransaction: deployment.operation.transaction_hash };
    savePrivate(metadataFile, JSON.stringify(metadata, null, 2) + '\n');
    if (process.argv.includes('--configure-local')) {
        configureLocalBridge(metadata);
    }
    console.log(`Local registry ready: ${contractAddress}.`);
} catch (error) {
    console.error(error.code ? `Local deployment failed (${error.code}). Preserve the journal and inspect the original network.` : error.message);
    process.exitCode = 1;
} finally {
    store?.close();
    rpc.destroy();
    signer.destroy();
}

function savePrivate(path, contents) {
    if (existsSync(path) && readFileSync(path, 'utf8') === contents) {
        chmodSync(path, 0o600);
        return;
    }
    const staged = `${path}.${randomBytes(8).toString('hex')}.tmp`;
    writeFileSync(staged, contents, { flag: 'wx', mode: 0o600 });
    renameSync(staged, path);
}

function configureLocalBridge(metadata) {
    const path = resolve(state, 'bridge.env');
    if (!existsSync(path) && ['bridge.sqlite', 'bridge.sqlite-wal', 'bridge.sqlite-shm', 'laravel-registry.env']
        .some(name => existsSync(resolve(state, name)))) {
        throw new Error('Existing journal or configuration requires the original bridge.env.');
    }

    const previous = existsSync(path) ? parseEnv(readFileSync(path, 'utf8')) : undefined;
    const token = previous?.BESU_BRIDGE_TOKEN ?? randomBytes(32).toString('hex');
    if (!/^[a-zA-Z0-9_-]{32,}$/.test(token)) {
        throw new Error('The existing bridge credential cannot be managed automatically.');
    }

    const identity = {
        CHAIN_ID: metadata.chainId, GENESIS_HASH: metadata.genesisHash,
        CONTRACT_ADDRESS: metadata.contractAddress.toLowerCase(), CODE_HASH: metadata.codeHash,
        SIGNER_ADDRESS: metadata.signerAddress.toLowerCase(), DEPLOYMENT_BLOCK: String(metadata.deploymentBlock),
    };
    const bridge = { PORT: String(bridgePort), TOKEN: token, RPC_URL: metadata.rpcUrl, SIGNER_URL: metadata.signerUrl,
        GAS_PRICE: metadata.gasPrice, ...identity };
    if (previous) {
        for (const [key, value] of Object.entries(bridge)) {
            const old = previous[`BESU_BRIDGE_${key}`] ?? (key === 'PORT' ? '3100' : undefined);
            if (old?.toLowerCase() !== value.toLowerCase() || (key === 'TOKEN' && old !== value)) {
                throw new Error(`Existing bridge settings differ for ${key}. Preserve and review the original configuration.`);
            }
        }
        chmodSync(path, 0o600);
    } else {
        savePrivate(path, environment('BESU_BRIDGE_', bridge));
    }
    savePrivate(resolve(state, 'laravel-registry.env'), environment('PAYROLL_REGISTRY_', {
        ENABLED: 'true', ORGANIZATION_ID: metadata.organizationId,
        BRIDGE_URL: `http://127.0.0.1:${bridgePort}`, BRIDGE_TOKEN: token, ...identity,
    }));
}

function environment(prefix, values) {
    return Object.entries(values).map(([key, value]) => `${prefix}${key}=${value}\n`).join('');
}
