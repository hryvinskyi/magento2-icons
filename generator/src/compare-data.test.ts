/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Comparing freshly generated data with the committed data: every file that differs, is missing or is no longer
 * generated is named; matching directories have nothing to report.
 */
import assert from 'node:assert/strict';
import { mkdtemp, mkdir, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { after, describe, it } from 'node:test';
import { compareDirectories } from './compare-data.ts';

const scratch = await mkdtemp(join(tmpdir(), 'icons-compare-'));
after(async () => rm(scratch, { recursive: true, force: true }));

async function directory(name: string, files: Record<string, string>): Promise<string> {
    const dir = join(scratch, name);
    await mkdir(dir, { recursive: true });
    for (const [file, content] of Object.entries(files)) {
        await mkdir(dirname(join(dir, file)), { recursive: true });
        await writeFile(join(dir, file), content);
    }
    return dir;
}

describe('the committed data against what the generator writes', () => {
    it('has nothing to report when every file matches', async () => {
        const fresh = await directory('same-fresh', { 'a.json': '{}\n' });
        const committed = await directory('same-committed', { 'a.json': '{}\n' });

        assert.deepEqual(await compareDirectories(fresh, committed), []);
    });

    it('names a file that differs, one that is not committed and one no longer generated', async () => {
        const fresh = await directory('fresh', { 'set/a.json': '{"x": 1}\n', 'set/b.json': '{}\n' });
        const committed = await directory('committed', { 'set/a.json': '{"x": 2}\n', 'c.json': '{}\n' });

        assert.deepEqual(await compareDirectories(fresh, committed), [
            `differs: ${join(committed, 'set/a.json')}`,
            `missing: ${join(committed, 'set/b.json')}`,
            `stale: ${join(committed, 'c.json')}`,
        ]);
    });
});
