/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The files of a set, fetched whole, and the one digest that pins them: a file that changed, one that is missing and one
 * that was added all change it.
 */
import { createHash } from 'node:crypto';
import type { FetchFile, SetSource } from './set-source.ts';

/** How many files are fetched at once. */
const AT_ONCE = 16;

/** Every file the source makes a set from, by its name. */
export async function filesOf(source: SetSource, fetchFile: FetchFile): Promise<ReadonlyMap<string, Uint8Array>> {
    const addresses = [...await source.addresses(fetchFile)];
    const files = new Map<string, Uint8Array>();
    for (let start = 0; start < addresses.length; start += AT_ONCE) {
        const batch = addresses.slice(start, start + AT_ONCE);
        const fetched = await Promise.all(batch.map(async ([name, url]): Promise<[string, Uint8Array]> => [name, await fetchFile(url)]));
        for (const [name, bytes] of fetched) {
            files.set(name, bytes);
        }
    }
    return files;
}

const sha256 = (content: Uint8Array | string): string => createHash('sha256').update(content).digest('hex');

/** The digest of a line `<name> <sha256 of the file>` for each file, sorted by name. */
export const digestOf = (files: ReadonlyMap<string, Uint8Array>): string =>
    sha256([...files.keys()].sort().map((name) => `${name} ${sha256(files.get(name) ?? '')}\n`).join(''));
