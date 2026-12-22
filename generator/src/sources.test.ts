/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Fetching the files: one that was fetched before is read from the cache directory, so a run that broke off goes on
 * where it stopped, and a server that is busy for a moment is asked again, a few times.
 */
import assert from 'node:assert/strict';
import { mkdtemp, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, describe, it } from 'node:test';
import { cachedFetch, patientFetch, TemporaryFailure } from './sources.ts';

const scratch = await mkdtemp(join(tmpdir(), 'icons-sources-'));
after(async () => rm(scratch, { recursive: true, force: true }));

describe('fetching the files of a set', () => {
    it('keeps every file, those of two servers under one path apart', async () => {
        const asked: string[] = [];
        const fetchFile = cachedFetch(scratch, async (url) => {
            asked.push(url);
            return new TextEncoder().encode(url);
        });
        const text = async (url: string): Promise<string> => new TextDecoder().decode(await fetchFile(url));

        assert.equal(await text('https://a.example/x/y.svg'), 'https://a.example/x/y.svg');
        assert.equal(await text('https://b.example/x/y.svg'), 'https://b.example/x/y.svg');
        assert.equal(await text('https://a.example/x/y.svg'), 'https://a.example/x/y.svg');
        assert.deepEqual(asked, ['https://a.example/x/y.svg', 'https://b.example/x/y.svg']);
    });

    it('asks a busy server again after a pause, the pause it named when it named one', async () => {
        const pauses: number[] = [];
        const answers: (TemporaryFailure | Uint8Array)[] = [new TemporaryFailure('busy'), new TemporaryFailure('busy', 7_000), new Uint8Array([1])];
        const fetchFile = patientFetch(async () => {
            const answer = answers.shift();
            if (answer === undefined || answer instanceof Error) {
                throw answer ?? new Error('asked too often');
            }
            return answer;
        }, async (ms) => void pauses.push(ms));

        assert.deepEqual(await fetchFile('https://a.example/x.svg'), new Uint8Array([1]));
        assert.deepEqual(pauses, [1_000, 7_000]);
    });

    it('gives up when the server stays busy, and at once when the file is not there', async () => {
        const asked: string[] = [];
        const failing = (error: Error) => patientFetch(async (url) => {
            asked.push(url);
            throw error;
        }, async () => undefined);

        await assert.rejects(failing(new TemporaryFailure('busy'))('busy'), /busy/);
        await assert.rejects(failing(new Error('answered 404'))('gone'), /404/);
        assert.deepEqual(asked, ['busy', 'busy', 'busy', 'busy', 'gone']);
    });
});
