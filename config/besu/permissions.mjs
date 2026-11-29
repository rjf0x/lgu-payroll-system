import { chmodSync, lstatSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

export function runtimeUser() {
    const uid = process.getuid?.();
    if (uid === 0) {
        throw new Error('Run local blockchain provisioning as the regular checkout owner with Docker access, without sudo.');
    }
    return uid === undefined ? '1000:1000' : `${uid}:${process.getgid()}`;
}

export function protectPath(path, { directory = false, optional = false } = {}) {
    let entry;
    try {
        entry = lstatSync(path);
    } catch (error) {
        if (error.code === 'ENOENT' && optional) return false;
        throw new Error(`Cannot inspect ${path} (${error.code}). Check the parent directory ownership and access.`);
    }

    if (directory ? !entry.isDirectory() : !entry.isFile()) {
        throw new Error(`Expected a regular ${directory ? 'directory' : 'file'} at ${path}. Review this path before starting Besu.`);
    }

    const uid = process.getuid?.();
    if (uid !== undefined) {
        if (entry.uid !== uid) {
            throw new Error(`${path} belongs to UID:GID ${entry.uid}:${entry.gid}, expected owner UID ${uid}. Stop the stack and follow the scoped ownership repair in README.md.`);
        }

        const mode = directory ? 0o700 : 0o600;
        if ((entry.mode & 0o7777) !== mode) {
            if (!directory && entry.nlink !== 1) {
                throw new Error(`Cannot safely change permissions for hard-linked file ${path}. Review its ownership and links first.`);
            }
            try {
                chmodSync(path, mode);
                if ((lstatSync(path).mode & 0o7777) !== mode) {
                    throw new Error('mode was not applied');
                }
            } catch (error) {
                if (error.code === 'ENOENT' && optional) return false;
                throw new Error(`Cannot set owner-only permissions on ${path} (${error.code ?? error.message}). Use a local filesystem that supports Linux ownership and modes.`);
            }
        }
    }

    return true;
}

export function protectTree(path) {
    if (!protectPath(path, { directory: true, optional: true })) return;
    let entries;
    try {
        entries = readdirSync(path, { withFileTypes: true });
    } catch (error) {
        if (error.code === 'ENOENT') return;
        throw new Error(`Cannot list ${path} (${error.code}). Check the directory ownership and access.`);
    }
    for (const entry of entries) {
        const child = join(path, entry.name);
        if (entry.isDirectory()) {
            protectTree(child);
        } else {
            protectPath(child, { optional: true });
        }
    }
}
