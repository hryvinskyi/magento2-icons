/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A set drawn in two JSON files of an npm package, at one version: `drawings` holds every glyph as a list of elements
 * by name (`{"tag": [["path", {"d": "…"}], …]}`), `tags` the words each is found by (`{"tag": ["price", …]}`).
 *
 * ```json
 * {"kind": "npm-icon-nodes", "package": "lucide-static", "version": "1.94.0", "drawings": "icon-nodes.json",
 *   "tags": "tags.json"}
 * ```
 */
import { isJsonObject, type JsonObject } from './json-object.ts';
import { GLYPH_NAME, text } from './manifest-members.ts';
import { drawingOfNodes } from './node-drawing.ts';
import { textOf, type SetSource } from './set-source.ts';

const FILE = /^[A-Za-z0-9_.-]+(?:\/[A-Za-z0-9_.-]+)*\.json$/;

/** A tag is a short text on one line. */
const isTag = (value: unknown): value is string => typeof value === 'string' && /^\P{Cc}{1,64}$/u.test(value) && value.trim() !== '';

/** The members of one of the files, by glyph name. */
function byName(files: ReadonlyMap<string, Uint8Array>, file: string): readonly (readonly [string, unknown])[] {
    const bytes = files.get(file);
    const members: unknown = bytes === undefined ? undefined : JSON.parse(textOf(bytes));
    if (!isJsonObject(members)) {
        throw new Error(`${file} is not an object of glyph names`);
    }
    const entries = Object.entries(members);
    const strange = entries.find(([name]) => !GLYPH_NAME.test(name));
    if (strange !== undefined) {
        throw new Error(`${file} holds "${strange[0]}", which is not a glyph name`);
    }
    return entries;
}

export function npmIconNodes(source: JsonObject, at: string): SetSource {
    const pkg = text(source, 'package', at, /^(?:@[a-z0-9-]+\/)?[a-z0-9.-]+$/);
    const version = text(source, 'version', at, /^\d+\.\d+\.\d+$/);
    const drawings = text(source, 'drawings', at, FILE);
    const tags = text(source, 'tags', at, FILE);

    return {
        origin: `npm:${pkg}@${version}`,
        async addresses() {
            return new Map([drawings, tags].map((file) => [file, `https://unpkg.com/${pkg}@${version}/${file}`]));
        },
        icons(files) {
            const glyphs = new Map<string, readonly string[]>();
            for (const [name, nodes] of byName(files, drawings)) {
                try {
                    glyphs.set(name, drawingOfNodes(nodes));
                } catch (error) {
                    throw new Error(`the glyph ${name} of ${drawings} cannot be read as an icon`, { cause: error });
                }
            }
            const words = new Map<string, readonly string[]>();
            for (const [name, list] of byName(files, tags)) {
                if (!Array.isArray(list) || !list.every(isTag)) {
                    throw new Error(`${tags} gives the glyph ${name} something that is not a list of tags`);
                }
                words.set(name, list);
            }
            return { glyphs, tags: words };
        },
    };
}
