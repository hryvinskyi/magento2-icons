/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Generating the data files from a manifest: a set's glyphs are split into a file per first character, one glyph per
 * line, with a file of the names and tags they are found by; a set whose downloaded files are not the pinned ones, or
 * an alias to a glyph the set does not hold, stops the run before any file is produced.
 */
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { describe, it } from 'node:test';
import { generateSets } from './generate.ts';
import { parseManifest } from './manifest.ts';

const encoder = new TextEncoder();
const COMMIT = '0123456789abcdef0123456789abcdef01234567';
const TREE = `https://api.github.com/repos/some/icons/git/trees/${COMMIT}:web`;
const RAW = `https://raw.githubusercontent.com/some/icons/${COMMIT}/web`;
const NPM = 'https://unpkg.com/some-icons@1.2.3';

const svg = (d: string): string =>
    `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 -960 960 960"><path d="${d}"/></svg>`;

const directory = (...names: string[]): string => JSON.stringify({ tree: names.map((path) => ({ path, type: 'tree' })), truncated: false });

const FILES: Readonly<Record<string, string>> = {
    [TREE]: directory('sell', '123', 'add'),
    [`${RAW}/sell/outlined/sell_20px.svg`]: svg('M1-1h2Z'),
    [`${RAW}/123/outlined/123_20px.svg`]: svg('M3-3h4Z'),
    [`${RAW}/add/outlined/add_20px.svg`]: svg('M2-2h3Z'),
    [`${NPM}/icon-nodes.json`]: '{"tag": [["path", {"d": "M1 1h2"}], ["line", {"x1": "1", "x2": "2", "y1": "3", "y2": "4"}]], "plus": [["path", {"d": "M5 12h14"}]]}',
    [`${NPM}/tags.json`]: '{"tag": ["price", "sale"], "plus": ["+"]}',
};

const serving = (files: Readonly<Record<string, string>>) => async (url: string): Promise<Uint8Array> => {
    const text = files[url];
    if (text === undefined) {
        throw new Error(`no file at ${url}`);
    }
    return encoder.encode(text);
};

/** The digest of a set: sha256 over a line "name sha256" for each of its files, sorted by name. */
const digest = (files: Readonly<Record<string, string>>): string => {
    const sha = (text: string): string => createHash('sha256').update(text).digest('hex');
    return sha(Object.keys(files).sort().map((name) => `${name} ${sha(files[name] ?? '')}\n`).join(''));
};

const directorySource = (overrides: Record<string, unknown> = {}): Record<string, unknown> => ({
    kind: 'github-directory', repository: 'some/icons', commit: COMMIT, directory: 'web', file: '{name}/outlined/{name}_20px.svg', otherBoxes: [], ...overrides,
});

const symbols = (overrides: Record<string, unknown> = {}): Record<string, unknown> => ({
    code: 'symbols',
    licence: 'Apache-2.0',
    viewBox: '0 -960 960 960',
    source: directorySource(),
    sha256: digest({ 123: svg('M3-3h4Z'), add: svg('M2-2h3Z'), sell: svg('M1-1h2Z') }),
    aliases: { local_offer: 'sell' },
    ...overrides,
});

const strokes = (overrides: Record<string, unknown> = {}): Record<string, unknown> => ({
    code: 'strokes',
    licence: 'ISC',
    viewBox: '0 0 24 24',
    source: { kind: 'npm-icon-nodes', package: 'some-icons', version: '1.2.3', drawings: 'icon-nodes.json', tags: 'tags.json' },
    sha256: digest({ 'icon-nodes.json': FILES[`${NPM}/icon-nodes.json`] ?? '', 'tags.json': FILES[`${NPM}/tags.json`] ?? '' }),
    aliases: { local_offer: 'tag' },
    ...overrides,
});

const generate = async (set: Record<string, unknown>, files = FILES): Promise<ReadonlyMap<string, string>> =>
    generateSets(parseManifest({ sets: [set] }), serving(files));

describe('generating the glyph data', () => {
    it('writes a file for every first character a name can have, and one of names', async () => {
        const files = await generate(symbols());

        assert.deepEqual(
            [...files.keys()].sort(),
            [...'0123456789abcdefghijklmnopqrstuvwxyz', 'names'].map((part) => `symbols/${part}.json`).sort(),
        );
    });

    it('puts each glyph and each alias into the file of its own first character, with the place the set came from', async () => {
        const files = await generate(symbols());
        const source = `    "source": {"from": "github.com/some/icons@${COMMIT}", "licence": "Apache-2.0"},`;

        assert.equal(files.get('symbols/s.json'), ['{', source, '    "glyphs": {', '        "sell": ["M1-1h2Z"]', '    },', '    "aliases": {}', '}', ''].join('\n'));
        assert.equal(files.get('symbols/l.json'), ['{', source, '    "glyphs": {},', '    "aliases": {', '        "local_offer": "sell"', '    }', '}', ''].join('\n'));
        assert.match(files.get('symbols/1.json') ?? '', /"123": \["M3-3h4Z"\]/);
    });

    it('lists the names in order, each with its tags and the aliases it is also known by', async () => {
        const source = '    "source": {"from": "npm:some-icons@1.2.3", "licence": "ISC"},';

        assert.equal(
            (await generate(strokes())).get('strokes/names.json'),
            ['{', source, '    "names": {', '        "plus": ["+"],', '        "tag": ["price", "sale", "local_offer"]', '    }', '}', ''].join('\n'),
        );
        assert.match((await generate(symbols())).get('symbols/names.json') ?? '', /"123": \[\],\n {8}"add": \[\],\n {8}"sell": \["local_offer"\]\n/);
    });

    it('reads the drawings of a set that comes as one file of elements', async () => {
        assert.match((await generate(strokes())).get('strokes/t.json') ?? '', /"tag": \["M1 1h2", "M1 3L2 4"\]/);
    });

    it('stops when a file of the set is not the pinned one, and when a name was added to the set', async () => {
        await assert.rejects(generate(symbols(), { ...FILES, [`${RAW}/add/outlined/add_20px.svg`]: svg('M9-9h9Z') }), /symbols.*pins/s);
        await assert.rejects(
            generate(symbols(), { ...FILES, [TREE]: directory('sell', '123', 'add', 'more'), [`${RAW}/more/outlined/more_20px.svg`]: svg('M1-1h2Z') }),
            /symbols.*pins/s,
        );
    });

    it('stops at a set that is not pinned yet', async () => {
        await assert.rejects(generate(symbols({ sha256: '' })), /symbols.*npm run pin/s);
    });

    it('stops when the repository lists only a part of the directory', async () => {
        await assert.rejects(generate(symbols(), { ...FILES, [TREE]: JSON.stringify({ tree: [], truncated: true }) }), /truncated/);
    });

    it('draws a glyph from the file the source names for it, and every other one from the common file', async () => {
        const drawn = await generate(
            symbols({
                source: directorySource({ files: { sell: '{name}/outlined/{name}_24px.svg' } }),
                sha256: digest({ 123: svg('M3-3h4Z'), add: svg('M2-2h3Z'), sell: svg('M9-9h8Z') }),
            }),
            { ...FILES, [`${RAW}/sell/outlined/sell_24px.svg`]: svg('M9-9h8Z') },
        );

        assert.match(drawn.get('symbols/s.json') ?? '', /"sell": \["M9-9h8Z"\]/);
        assert.match(drawn.get('symbols/a.json') ?? '', /"add": \["M2-2h3Z"\]/);
    });

    it('refuses a file named for a glyph the directory does not hold', async () => {
        await assert.rejects(generate(symbols({ source: directorySource({ files: { sel: '{name}/{name}.svg' } }) })), /"sel"/);
    });

    it('refuses a file outside the directory at the pinned commit', () => {
        const source = directorySource({ files: { sell: '../../another-commit/web/{name}.svg' } });

        assert.throws(() => parseManifest({ sets: [symbols({ source })] }), /files\.sell/);
    });

    it('refuses an alias to a glyph the set does not hold', async () => {
        await assert.rejects(generate(symbols({ aliases: { local_offer: 'tag' } })), /local_offer.*tag/);
    });

    it('refuses an alias that hides a glyph of the same name', async () => {
        await assert.rejects(generate(symbols({ aliases: { add: 'sell' } })), /add/);
    });

    it('refuses a manifest with a kind of source it does not know, naming it', () => {
        assert.throws(() => parseManifest({ sets: [symbols({ source: { kind: 'zip' } })] }), /zip/);
    });
});
