import assert from 'node:assert/strict';
import { chmodSync, linkSync, mkdirSync, mkdtempSync, readFileSync, rmSync, statSync, symlinkSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import { protectPath, protectTree, runtimeUser } from '../../config/besu/permissions.mjs';

function fixture(t) {
    const path = mkdtempSync(join(tmpdir(), 'lgu-besu-permissions-'));
    t.after(() => rmSync(path, { recursive: true, force: true }));
    return path;
}

test('repairs owner permissions in private validator state without changing bytes', { skip: process.platform !== 'linux' }, t => {
    const root = fixture(t);
    const validator = join(root, 'validator1');
    mkdirSync(validator);
    const key = join(validator, 'key');
    writeFileSync(key, 'synthetic key fixture');
    chmodSync(validator, 0o500);
    chmodSync(key, 0o000);

    protectTree(validator);

    assert.equal(statSync(validator).mode & 0o777, 0o700);
    assert.equal(statSync(key).mode & 0o777, 0o600);
    assert.equal(readFileSync(key, 'utf8'), 'synthetic key fixture');
});

test('reports foreign ownership before changing file permissions', { skip: process.platform !== 'linux' }, t => {
    const file = join(fixture(t), 'permissions.toml');
    writeFileSync(file, 'synthetic permission fixture');
    chmodSync(file, 0o640);
    const uid = process.getuid();
    t.mock.method(process, 'getuid', () => uid + 1);

    assert.throws(() => protectPath(file), /belongs to UID:GID .* scoped ownership repair/);
    assert.equal(statSync(file).mode & 0o777, 0o640);
});

test('rejects symlinks without changing the target', { skip: process.platform !== 'linux' }, t => {
    const root = fixture(t);
    const file = join(root, 'fixture');
    const key = join(root, 'key');
    writeFileSync(file, 'synthetic target');
    chmodSync(file, 0o644);
    symlinkSync(file, key);

    assert.throws(() => protectPath(key), /Expected a regular file/);
    assert.equal(statSync(file).mode & 0o777, 0o644);
});

test('refuses to change modes through hard links', { skip: process.platform !== 'linux' }, t => {
    const root = fixture(t);
    const file = join(root, 'fixture');
    const key = join(root, 'key');
    writeFileSync(file, 'synthetic target');
    chmodSync(file, 0o644);
    linkSync(file, key);

    assert.throws(() => protectPath(key), /Cannot safely change permissions for hard-linked file/);
    assert.equal(statSync(file).mode & 0o777, 0o644);
});

test('rejects a root UID for provisioning', { skip: process.platform !== 'linux' }, t => {
    t.mock.method(process, 'getuid', () => 0);
    assert.throws(() => runtimeUser(), /regular checkout owner.*without sudo/);
});
