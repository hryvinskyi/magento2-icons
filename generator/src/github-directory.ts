/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A set drawn in a directory of a GitHub repository, at one commit: the directory holds a directory for each glyph,
 * named after it, and `file` is the path of the glyph's SVG file from there, `{name}` standing for the name.
 *
 * ```json
 * {"kind": "github-directory", "repository": "owner/name", "commit": "<40 hex digits>", "directory": "symbols/web",
 *   "file": "{name}/outlined/{name}_20px.svg", "files": {"label": "{name}/outlined/{name}_24px.svg"},
 *   "otherBoxes": ["0 0 20 20"]}
 * ```
 *
 * `files` names another file of the directory for single glyphs, one of another size for example, and may be left out.
 * `otherBoxes` are the boxes besides the set's own that some of the files are drawn in. The names come from one listing
 * of the directory, which anybody may ask for without signing in.
 */
import { isJsonObject, type JsonObject } from './json-object.ts';
import { GLYPH_NAME, text, texts, textsByName, VIEW_BOX } from './manifest-members.ts';
import { textOf, type FetchFile, type SetSource } from './set-source.ts';
import { drawingOf } from './svg-drawing.ts';

/** Paths inside the repository at the commit: no part of one leads out of it. */
const PATH = /^(?!.*\.\.)[A-Za-z0-9_.-]+(?:\/[A-Za-z0-9_.-]+)*$/;
const FILE = /^(?!.*\.\.)(?:[A-Za-z0-9_.-]|\{name\})+(?:\/(?:[A-Za-z0-9_.-]|\{name\})+)*\.svg$/;

/** The names of the directories a listing holds; a listing GitHub cut short is refused. */
function namesIn(listing: unknown, url: string): readonly string[] {
    if (!isJsonObject(listing) || !Array.isArray(listing.tree) || listing.truncated !== false) {
        throw new Error(`${url} is not the whole listing of a directory (truncated, or of another form)`);
    }
    const names: string[] = [];
    for (const entry of listing.tree) {
        if (!isJsonObject(entry) || typeof entry.path !== 'string') {
            throw new Error(`${url} lists something that has no name`);
        }
        if (entry.type !== 'tree') {
            continue;
        }
        if (!GLYPH_NAME.test(entry.path)) {
            throw new Error(`${url} lists "${entry.path}", which is not a glyph name`);
        }
        names.push(entry.path);
    }
    return names;
}

export function githubDirectory(source: JsonObject, at: string): SetSource {
    const repository = text(source, 'repository', at, /^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/);
    const commit = text(source, 'commit', at, /^[0-9a-f]{40}$/);
    const directory = text(source, 'directory', at, PATH);
    const file = text(source, 'file', at, FILE);
    const fileOf: ReadonlyMap<string, string> = source.files === undefined ? new Map() : textsByName(source, 'files', at, FILE);
    const otherBoxes = texts(source, 'otherBoxes', at, VIEW_BOX);

    return {
        origin: `github.com/${repository}@${commit}`,
        async addresses(fetchFile: FetchFile) {
            const listing = `https://api.github.com/repos/${repository}/git/trees/${commit}:${encodeURIComponent(directory)}`;
            const names = namesIn(JSON.parse(textOf(await fetchFile(listing))), listing);
            const unknown = [...fileOf.keys()].find((name) => !names.includes(name));
            if (unknown !== undefined) {
                throw new Error(`${at}.files names a file for "${unknown}", which ${listing} does not list`);
            }
            return new Map(names.map((name) => [
                name,
                `https://raw.githubusercontent.com/${repository}/${commit}/${directory}/${(fileOf.get(name) ?? file).replaceAll('{name}', name)}`,
            ]));
        },
        icons(files, viewBox) {
            const glyphs = new Map<string, readonly string[]>();
            for (const [name, bytes] of files) {
                try {
                    glyphs.set(name, drawingOf(textOf(bytes), viewBox, otherBoxes));
                } catch (error) {
                    throw new Error(`the file of the glyph ${name} cannot be read as an icon`, { cause: error });
                }
            }
            return { glyphs, tags: new Map() };
        },
    };
}
