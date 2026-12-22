/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The manifest (`manifest.json`): every set the module ships, whole, pinned to one version of one source.
 *
 * ```json
 * {"sets": [{"code": "lucide", "licence": "ISC", "viewBox": "0 0 24 24", "source": {"kind": "npm-icon-nodes", …},
 *   "sha256": "<64 hex digits>", "aliases": {"local_offer": "tag"}}]}
 * ```
 *
 * `source` says where the drawings come from; its other members depend on its `kind`. `sha256` pins the files of the set,
 * the list of them included: it is the digest of a line `<name> <sha256 of the file>` for each file, sorted by name, and
 * empty until the set is pinned. An alias is a name the set answers for a glyph its source draws under another name.
 * Names are lower-case words joined by `_` or `-`; a set's code is lower-case words joined by `-`.
 */
import { githubDirectory } from './github-directory.ts';
import { isJsonObject, type JsonObject } from './json-object.ts';
import { GLYPH_NAME, ManifestError, text, textsByName, VIEW_BOX } from './manifest-members.ts';
import { npmIconNodes } from './npm-icon-nodes.ts';
import type { SetSource } from './set-source.ts';

export interface SetManifest {
    readonly code: string;
    readonly licence: string;
    readonly viewBox: string;
    readonly source: SetSource;
    /** The digest of the set's files; '' while the set is not pinned. */
    readonly sha256: string;
    /** Alias → the glyph name it stands for. */
    readonly aliases: ReadonlyMap<string, string>;
}

export interface Manifest {
    readonly sets: readonly SetManifest[];
}

/** How each kind of source reads its members. */
const SOURCES: ReadonlyMap<string, (source: JsonObject, at: string) => SetSource> = new Map([
    ['github-directory', githubDirectory],
    ['npm-icon-nodes', npmIconNodes],
]);

function sourceOf(set: JsonObject, at: string): SetSource {
    const raw = set.source;
    if (!isJsonObject(raw)) {
        throw new ManifestError(`${at}.source is not an object`);
    }
    const kind = text(raw, 'kind', `${at}.source`, /./);
    const read = SOURCES.get(kind);
    if (read === undefined) {
        throw new ManifestError(`${at}.source.kind is "${kind}", none of ${[...SOURCES.keys()].join(', ')}`);
    }
    return read(raw, `${at}.source`);
}

function setOf(raw: unknown, at: string): SetManifest {
    if (!isJsonObject(raw)) {
        throw new ManifestError(`${at} is not an object`);
    }
    return {
        code: text(raw, 'code', at, /^[a-z0-9]+(?:-[a-z0-9]+)*$/),
        licence: text(raw, 'licence', at, /./),
        viewBox: text(raw, 'viewBox', at, VIEW_BOX),
        source: sourceOf(raw, at),
        sha256: text(raw, 'sha256', at, /^(?:[0-9a-f]{64})?$/),
        aliases: textsByName(raw, 'aliases', at, GLYPH_NAME),
    };
}

/** The manifest, read from its parsed JSON. */
export function parseManifest(raw: unknown): Manifest {
    if (!isJsonObject(raw) || !Array.isArray(raw.sets)) {
        throw new ManifestError('expected {"sets": [...]}');
    }
    const sets = raw.sets.map((set: unknown, index: number) => setOf(set, `sets[${index}]`));
    const codes = new Set(sets.map((set) => set.code));
    if (codes.size !== sets.length) {
        throw new ManifestError('two sets share a code');
    }
    return { sets };
}
