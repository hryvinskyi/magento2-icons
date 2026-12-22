/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Compares a directory of freshly generated data files with the committed one, file by file and byte for byte.
 */
import { readdir, readFile } from 'node:fs/promises';
import { join, relative } from 'node:path';

/** Every file of a directory and the directories in it, by its path from there, in order. */
export async function filesIn(dir: string): Promise<string[]> {
    const entries = await readdir(dir, { recursive: true, withFileTypes: true });
    return entries.filter((entry) => entry.isFile()).map((entry) => relative(dir, join(entry.parentPath, entry.name))).sort();
}

/** One line per problem, in file name order and the stale files last: `differs: <file>`, `missing: <file>` (generated, not committed), `stale: <file>`. */
export async function compareDirectories(fresh: string, committed: string): Promise<string[]> {
    const problems: string[] = [];
    const kept = new Set(await filesIn(committed));
    for (const file of await filesIn(fresh)) {
        if (!kept.delete(file)) {
            problems.push(`missing: ${join(committed, file)}`);
            continue;
        }
        const [built, held] = await Promise.all([readFile(join(fresh, file)), readFile(join(committed, file))]);
        if (!built.equals(held)) {
            problems.push(`differs: ${join(committed, file)}`);
        }
    }
    for (const file of kept) {
        problems.push(`stale: ${join(committed, file)}`);
    }
    return problems;
}
