/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How the files are fetched: over HTTPS without signing in, asking a busy server again a few times, and through a cache
 * directory that keeps every file, so a run that broke off goes on where it stopped. The cache holds untrusted bytes;
 * nothing in it is run, and a set's files are checked against the manifest's digest before they are read.
 */
import { mkdir, readFile, rename, writeFile } from 'node:fs/promises';
import { dirname, isAbsolute, join, relative } from 'node:path';
import type { FetchFile } from './set-source.ts';

/** How long one download may take. */
const DEADLINE_MS = 30_000;

/** The pauses before a file is asked for again. */
const PAUSES_MS = [1_000, 4_000, 15_000];

/** The longest pause a server may ask for. */
const LONGEST_PAUSE_MS = 120_000;

/** A failure that may be over in a moment: a server that is busy, a connection that broke. */
export class TemporaryFailure extends Error {
    /** The pause the server asked for, when it did. */
    readonly pause: number | undefined;

    constructor(message: string, pause?: number, options?: ErrorOptions) {
        super(message, options);
        this.name = 'TemporaryFailure';
        this.pause = pause;
    }
}

const isTemporary = (status: number): boolean => status === 408 || status === 429 || status >= 500;

/** The pause of a `Retry-After` header written in seconds. */
function pauseOf(response: Response): number | undefined {
    const seconds = Number(response.headers.get('retry-after') ?? '');
    return seconds > 0 ? Math.min(seconds * 1_000, LONGEST_PAUSE_MS) : undefined;
}

/** Downloads a file, failing on any answer but a success. */
export const download: FetchFile = async (url: string): Promise<Uint8Array> => {
    let response: Response;
    let bytes: ArrayBuffer;
    try {
        response = await fetch(url, {
            signal: AbortSignal.timeout(DEADLINE_MS),
            redirect: 'follow',
            headers: { 'user-agent': 'icons-generator' },
        });
        bytes = await response.arrayBuffer();
    } catch (error) {
        throw new TemporaryFailure(`${url} could not be fetched`, undefined, { cause: error });
    }
    if (isTemporary(response.status)) {
        throw new TemporaryFailure(`${url} answered ${response.status}`, pauseOf(response));
    }
    if (!response.ok) {
        throw new Error(`${url} answered ${response.status}`);
    }
    return new Uint8Array(bytes);
};

const sleep = async (ms: number): Promise<void> => new Promise((resolve) => {
    setTimeout(resolve, ms);
});

/** Fetches with `fetchFile`, again after a pause when it failed for a moment, until the pauses are used up. */
export function patientFetch(fetchFile: FetchFile, wait: (ms: number) => Promise<void> = sleep): FetchFile {
    return async (url: string): Promise<Uint8Array> => {
        for (const pause of PAUSES_MS) {
            try {
                return await fetchFile(url);
            } catch (error) {
                if (!(error instanceof TemporaryFailure)) {
                    throw error;
                }
                await wait(error.pause ?? pause);
            }
        }
        return fetchFile(url);
    };
}

/** Fetches through `cacheDir`: a file already there is read, any other is fetched with `fetchFile` and kept whole. */
export function cachedFetch(cacheDir: string, fetchFile: FetchFile): FetchFile {
    return async (url: string): Promise<Uint8Array> => {
        const { host, pathname } = new URL(url);
        const target = join(cacheDir, host, pathname);
        const inside = relative(cacheDir, target);
        if (inside.startsWith('..') || isAbsolute(inside)) {
            throw new Error(`${url} would be cached outside ${cacheDir}`);
        }
        try {
            return new Uint8Array(await readFile(target));
        } catch (error) {
            if (!(error instanceof Error && 'code' in error && error.code === 'ENOENT')) {
                throw error;
            }
        }
        const bytes = await fetchFile(url);
        await mkdir(dirname(target), { recursive: true });
        await writeFile(`${target}.part`, bytes);
        await rename(`${target}.part`, target);
        return bytes;
    };
}
