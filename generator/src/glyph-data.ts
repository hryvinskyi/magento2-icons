/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The text of a set's data files, as the module's PHP reads them. A set is split into a file for each first character
 * a name can have, an empty one included, so that a reader finds the file of a name without a list of files; one more
 * file holds the names with the words they are found by. Entries are sorted by name and stand on a line each, so a
 * change to one glyph is one line of a diff.
 *
 * ```json
 * {
 *     "source": {"from": "…", "licence": "…"},
 *     "glyphs": {
 *         "sell": ["M…"]
 *     },
 *     "aliases": {}
 * }
 * ```
 */
import type { Icons } from './set-source.ts';

export interface SetData extends Icons {
    readonly origin: string;
    readonly licence: string;
    readonly aliases: ReadonlyMap<string, string>;
}

const INITIALS = [...'0123456789abcdefghijklmnopqrstuvwxyz'];

const inOrder = (names: Iterable<string>): string[] => [...names].sort();

const list = (items: readonly string[]): string => `[${items.map((item) => JSON.stringify(item)).join(', ')}]`;

const members = (names: readonly string[], write: (name: string) => string): string =>
    names.length === 0 ? '{}' : `{\n${names.map((name) => `        ${JSON.stringify(name)}: ${write(name)}`).join(',\n')}\n    }`;

/** The words a glyph is found by: those of its source, then its aliases. */
const tagsOf = (data: SetData, name: string): readonly string[] =>
    [...new Set([...data.tags.get(name) ?? [], ...inOrder([...data.aliases].filter(([, glyph]) => glyph === name).map(([alias]) => alias))])];

/** The set's data files: `<first character>.json` for the glyphs and aliases, `names.json` for the search. */
export function dataFilesOf(data: SetData): ReadonlyMap<string, string> {
    const file = (sections: Readonly<Record<string, string>>): string => {
        const source = `{"from": ${JSON.stringify(data.origin)}, "licence": ${JSON.stringify(data.licence)}}`;
        return `{\n${Object.entries({ source, ...sections }).map(([key, value]) => `    "${key}": ${value}`).join(',\n')}\n}\n`;
    };
    const startingWith = (names: Iterable<string>, initial: string): string[] => inOrder(names).filter((name) => name.startsWith(initial));
    const files = new Map(INITIALS.map((initial) => [`${initial}.json`, file({
        glyphs: members(startingWith(data.glyphs.keys(), initial), (name) => list(data.glyphs.get(name) ?? [])),
        aliases: members(startingWith(data.aliases.keys(), initial), (name) => JSON.stringify(data.aliases.get(name) ?? '')),
    })]));
    return files.set('names.json', file({ names: members(inOrder(data.glyphs.keys()), (name) => list(tagsOf(data, name))) }));
}
