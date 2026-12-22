/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Where a set's drawings come from. Each kind of source knows which files a set is made from and how to read them; the
 * rest of the generator knows neither.
 */

/** Fetches the bytes at an address. */
export type FetchFile = (url: string) => Promise<Uint8Array>;

/** What the files of a set hold. */
export interface Icons {
    /** Glyph name → the path data that draws it. */
    readonly glyphs: ReadonlyMap<string, readonly string[]>;
    /** Glyph name → the words its source finds it by; a glyph without any may be missing. */
    readonly tags: ReadonlyMap<string, readonly string[]>;
}

export interface SetSource {
    /** The one version of the source the set is made from, as the data files name it. */
    readonly origin: string;
    /** The address of every file the set is made from, by the name the set's digest lists it under. */
    addresses(fetchFile: FetchFile): Promise<ReadonlyMap<string, string>>;
    /** Reads the files, given by the same names, as drawings in `viewBox`. */
    icons(files: ReadonlyMap<string, Uint8Array>, viewBox: string): Icons;
}

const decoder = new TextDecoder('utf-8', { fatal: true });

export const textOf = (bytes: Uint8Array): string => decoder.decode(bytes);
