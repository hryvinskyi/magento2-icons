/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Proves the committed glyph data is exactly what the manifest generates: generates into a scratch directory (through
 * `--cache <dir>` when given) and compares every file byte for byte with `data/`. A file that differs, is missing or is
 * committed without the generator producing it fails the check (exit code 1).
 */
import { execFileSync } from 'node:child_process';
import { mkdtemp, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parseArgs } from 'node:util';
import { compareDirectories } from '../src/compare-data.ts';

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const DATA = resolve(ROOT, '../data');

const { values } = parseArgs({ options: { cache: { type: 'string' } } });
const scratch = await mkdtemp(join(tmpdir(), 'icons-verify-'));
let problems: string[] = [];
try {
    const cache = values.cache === undefined ? [] : ['--cache', resolve(values.cache)];
    execFileSync(process.execPath, [join(ROOT, 'scripts/generate.ts'), '--out', scratch, ...cache], { stdio: 'inherit' });
    problems = await compareDirectories(scratch, DATA);
} finally {
    await rm(scratch, { recursive: true, force: true });
}
if (problems.length > 0) {
    console.error(`The committed glyph data is out of date. Run npm run generate.\n  ${problems.join('\n  ')}`);
    process.exit(1);
}
console.log(`The glyph data in ${DATA} matches the manifest.`);
