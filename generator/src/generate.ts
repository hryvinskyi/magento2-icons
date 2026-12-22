/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Generating the data files of every set from the manifest. A set's files are fetched through the given function and
 * checked as a whole against the digest the manifest pins before any of them is read, and only the drawings are kept.
 * Any fault stops the run before a single file is returned, so a caller writes all of the data or none of it.
 */
import { dataFilesOf } from './glyph-data.ts';
import type { Manifest, SetManifest } from './manifest.ts';
import { digestOf, filesOf } from './set-files.ts';
import type { FetchFile } from './set-source.ts';

function checkAliases(set: SetManifest, glyphs: ReadonlyMap<string, unknown>): void {
    for (const [alias, glyph] of set.aliases) {
        if (glyphs.has(alias)) {
            throw new Error(`${set.code}: the alias ${alias} hides the glyph of the same name`);
        }
        if (!glyphs.has(glyph)) {
            throw new Error(`${set.code}: the alias ${alias} stands for ${glyph}, a glyph the set does not hold`);
        }
    }
}

async function dataOf(set: SetManifest, fetchFile: FetchFile): Promise<ReadonlyMap<string, string>> {
    if (set.sha256 === '') {
        throw new Error(`${set.code} is not pinned; npm run pin writes the digest of its files into the manifest`);
    }
    const files = await filesOf(set.source, fetchFile);
    const found = digestOf(files);
    if (found !== set.sha256) {
        throw new Error(`${set.code}: the ${files.size} files from ${set.source.origin} are not the pinned ones; `
            + `their digest is ${found}, the manifest pins ${set.sha256}`);
    }
    const icons = set.source.icons(files, set.viewBox);
    checkAliases(set, icons.glyphs);
    return dataFilesOf({ ...icons, origin: set.source.origin, licence: set.licence, aliases: set.aliases });
}

/** Every set's data files, by their paths inside the data directory (`<code>/<file>`). */
export async function generateSets(manifest: Manifest, fetchFile: FetchFile): Promise<ReadonlyMap<string, string>> {
    const files = new Map<string, string>();
    for (const set of manifest.sets) {
        for (const [file, content] of await dataOf(set, fetchFile)) {
            files.set(`${set.code}/${file}`, content);
        }
    }
    return files;
}
