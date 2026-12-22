/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Generates the module's glyph data files from `manifest.json` into `data/` (or `--out <dir>`), fetching the pinned
 * files through a cache directory (`--cache <dir>`, `node_modules/.cache/icons-sources` when left out) that a run which
 * broke off goes on from. Nothing is written unless every set generates; then every `*.json` file in the output
 * directory that no set produced is removed, since the directory belongs to the generator alone.
 */
import { mkdir, readFile, rm, writeFile } from 'node:fs/promises';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parseArgs } from 'node:util';
import { filesIn } from '../src/compare-data.ts';
import { generateSets } from '../src/generate.ts';
import { parseManifest } from '../src/manifest.ts';
import { cachedFetch, download, patientFetch } from '../src/sources.ts';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');

const { values } = parseArgs({ options: { out: { type: 'string' }, cache: { type: 'string' } } });
const out = resolve(values.out ?? join(ROOT, '../data'));
const cache = resolve(values.cache ?? join(ROOT, 'node_modules/.cache/icons-sources'));

const manifest = parseManifest(JSON.parse(await readFile(join(ROOT, 'manifest.json'), 'utf8')));
const files = await generateSets(manifest, cachedFetch(cache, patientFetch(download)));

for (const [file, content] of files) {
    await mkdir(dirname(join(out, file)), { recursive: true });
    await writeFile(join(out, file), content);
}
for (const file of await filesIn(out)) {
    if (file.endsWith('.json') && !files.has(file)) {
        await rm(join(out, file));
    }
}
console.log(`Generated ${files.size} data files of ${manifest.sets.length} sets into ${out}`);
