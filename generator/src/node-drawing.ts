/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads the drawing of an icon that comes as a list of elements, each a pair of its name and its attributes
 * (`[["path", {"d": "M3 9h18"}], …]`). The list is untrusted data: only what `elementPath` allows is kept.
 */
import { DrawingError, elementPath, type Attributes } from './drawing-elements.ts';
import { isJsonObject, type JsonObject } from './json-object.ts';

function attributesOf(raw: JsonObject): Attributes {
    const attributes = new Map<string, string>();
    for (const [name, value] of Object.entries(raw)) {
        if (typeof value !== 'string') {
            throw new DrawingError(`the attribute ${name} is not text`);
        }
        attributes.set(name, value);
    }
    return attributes;
}

function elementOf(node: unknown): string {
    const [name, attributes, ...more]: readonly unknown[] = Array.isArray(node) ? node : [];
    if (typeof name !== 'string' || !isJsonObject(attributes) || more.length > 0) {
        throw new DrawingError('an element is not a pair of its name and its attributes');
    }
    return elementPath(name, attributesOf(attributes));
}

/** The path data of every element of the list, in order. */
export function drawingOfNodes(nodes: unknown): readonly string[] {
    if (!Array.isArray(nodes) || nodes.length === 0) {
        throw new DrawingError('the icon is not a list of elements');
    }
    return nodes.map(elementOf);
}
