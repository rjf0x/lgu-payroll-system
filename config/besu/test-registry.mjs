import { execFileSync } from 'node:child_process';
import { resolve } from 'node:path';
import { root, rpc, rpcUrl } from './network.mjs';

const compilation = execFileSync('docker', [
    'run', '--rm', '--network', 'none', '--workdir', '/source',
    '--mount', `type=bind,source=${resolve(root, 'tests')},target=/source/tests,readonly`,
    '--mount', `type=bind,source=${resolve(root, 'app/Services/Blockchain')},target=/source/app/Services/Blockchain,readonly`,
    'ethereum/solc:0.8.30', '--base-path', '/source', '--evm-version', 'london', '--optimize', '--combined-json', 'bin',
    'tests/PayrollIntegrityRegistryTest.sol',
], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'inherit'] });

const { bin } = JSON.parse(compilation).contracts['tests/PayrollIntegrityRegistryTest.sol:PayrollIntegrityRegistryTest'];
const scenarios = [
    'Stores digest, schema, signer, timestamp and missing-record evidence',
    'Rejects unauthorized registration, permission grants and cross-organization writes',
    'Preserves original registration on duplicate or conflicting submissions',
    'Separates organizations, references and revisions with explicit ABI key encoding',
    'Supports registrar rotation and preserves historical signer evidence',
    'Rejects invalid revision, digest, schema and registrar; accepts max revision',
    'Enforces organization and UUID validation boundaries',
];

for (const [index, scenario] of scenarios.entries()) {
    const argument = index.toString(16).padStart(64, '0');
    // A contract-creation call runs the assertions without submitting a transaction.
    const result = await rpc(rpcUrl, 'eth_call', [{ data: `0x${bin}${argument}`, gas: '0x989680' }, 'latest']);
    if (!/^0x[0-9a-f]+$/i.test(result)) {
        throw new Error(`Invalid creation output: ${scenario}`);
    }
    console.log(`PASS ${scenario}`);
}
