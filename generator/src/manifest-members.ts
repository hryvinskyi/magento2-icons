/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reading the members of the manifest, each refused by its place in the file when it is not what it must be.
 */

import { isJsonObject, type JsonObject } from './json-object.ts';

/** A manifest that cannot be generated from. */
export class ManifestError extends Error {
    constructor(message: string) {
        super(`manifest: ${message}`);
        this.name = 'ManifestError';
    }
}

/** The form of a glyph name or alias. */
export const GLYPH_NAME = /^[a-z0-9]+(?:[_-][a-z0-9]+)*$/;

/** A view box: four whole numbers. */
export const VIEW_BOX = /^-?\d+ -?\d+ \d+ \d+$/;

/** A text member of this form. */
export function text(members: JsonObject, key: string, at: string, form: RegExp): string {
    const value = members[key];
    if (typeof value !== 'string' || !form.test(value)) {
        throw new ManifestError(`${at}.${key} is not a valid ${key}`);
    }
    return value;
}

/** A list of texts of this form. */
export function texts(members: JsonObject, key: string, at: string, form: RegExp): readonly string[] {
    const value = members[key];
    if (!Array.isArray(value) || !value.every((item: unknown): item is string => typeof item === 'string' && form.test(item))) {
        throw new ManifestError(`${at}.${key} is not a list of valid ${key}`);
    }
    return value;
}

/** An object that gives glyph names a text of this form each. */
export function textsByName(members: JsonObject, key: string, at: string, form: RegExp): ReadonlyMap<string, string> {
    const raw = members[key];
    if (!isJsonObject(raw)) {
        throw new ManifestError(`${at}.${key} is not an object`);
    }
    const read = new Map<string, string>();
    for (const [name, value] of Object.entries(raw)) {
        if (!GLYPH_NAME.test(name) || typeof value !== 'string' || !form.test(value)) {
            throw new ManifestError(`${at}.${key}.${name} is not a valid entry`);
        }
        read.set(name, value);
    }
    return read;
}
