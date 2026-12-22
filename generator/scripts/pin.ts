/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Pins the sets of `manifest.json` whose `sha256` is empty: fetches every file of such a set, through the same cache as
 * the generator (`--cache <dir>`), and writes the digest of them into the manifest. A set that is pinned already is not
 * touched; to take another version of a source, change it in the manifest and empty the `sha256`.
 */
import { readFile, writeFile } from 'node:fs/promises';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parseArgs } from 'node:util';
import { isJsonObject } from '../src/json-object.ts';
import { parseManifest } from '../src/manifest.ts';
import { digestOf, filesOf } from '../src/set-files.ts';
import { cachedFetch, download, patientFetch } from '../src/sources.ts';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const MANIFEST = join(ROOT, 'manifest.json');

const { values } = parseArgs({ options: { cache: { type: 'string' } } });
const fetchFile = cachedFetch(resolve(values.cache ?? join(ROOT, 'node_modules/.cache/icons-sources')), patientFetch(download));

const raw: unknown = JSON.parse(await readFile(MANIFEST, 'utf8'));
const digests = new Map<string, string>();
for (const set of parseManifest(raw).sets) {
    if (set.sha256 === '') {
        const files = await filesOf(set.source, fetchFile);
        digests.set(set.code, digestOf(files));
        console.log(`${set.code}: ${files.size} files from ${set.source.origin}`);
    }
}
for (const set of isJsonObject(raw) && Array.isArray(raw.sets) ? raw.sets : []) {
    if (isJsonObject(set) && typeof set.code === 'string') {
        Object.assign(set, { sha256: digests.get(set.code) ?? set.sha256 });
    }
}
await writeFile(MANIFEST, `${JSON.stringify(raw, null, 4)}\n`);
console.log(`Pinned ${digests.size} sets in ${MANIFEST}`);
