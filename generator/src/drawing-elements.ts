/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The elements an icon may be drawn with, wherever its drawing was read from, and the path data each becomes.
 *
 * An element may carry only its geometry: any other attribute could move it or change how it is drawn (`transform`,
 * `style`, `fill`, …) and is refused, as is any other element. The one exception is a dot: a circle of radius 1 or less
 * filled with `currentColor`, which a stroke-drawn set's 2-unit stroke covers whole, so it is kept as its outline and
 * draws the same. Path data must stay inside the path alphabet, and every coordinate must be a number.
 */
import { shapePath, type Point, type Shape } from './shape-paths.ts';

/** A file whose drawing cannot be read as an icon. */
export class DrawingError extends Error {
    constructor(message: string) {
        super(message);
        this.name = 'DrawingError';
    }
}

/** The characters SVG path data is written in. */
const PATH_ALPHABET = /^[MmLlHhVvCcSsQqTtAaZz0-9eE.,\s+-]+$/;

const NUMBER = /^[+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?$/;

export type Attributes = ReadonlyMap<string, string>;

const numberOf = (attributes: Attributes, name: string, fallback?: number): number => {
    const value = attributes.get(name);
    if (value === undefined) {
        if (fallback !== undefined) {
            return fallback;
        }
        throw new DrawingError(`the attribute ${name} is missing`);
    }
    if (!NUMBER.test(value.trim())) {
        throw new DrawingError(`${name}="${value}" is not a number`);
    }
    return Number(value);
};

function pointsOf(attributes: Attributes): readonly Point[] {
    const numbers = (attributes.get('points') ?? '').trim().split(/[\s,]+/).filter((part) => part !== '');
    if (numbers.length < 4 || numbers.length % 2 !== 0 || !numbers.every((part) => NUMBER.test(part))) {
        throw new DrawingError(`points="${attributes.get('points') ?? ''}" is not a list of points`);
    }
    const points: Point[] = [];
    for (let index = 0; index < numbers.length; index += 2) {
        points.push([Number(numbers[index]), Number(numbers[index + 1])]);
    }
    return points;
}

function pathData(attributes: Attributes): string {
    const d = (attributes.get('d') ?? '').trim();
    if (d === '' || !PATH_ALPHABET.test(d)) {
        throw new DrawingError(`d="${d}" is not path data`);
    }
    return d;
}

interface DrawingElement {
    /** The attributes the element may carry. */
    readonly attributes: readonly string[];
    readonly draw: (attributes: Attributes) => string;
}

const ELEMENTS: ReadonlyMap<string, DrawingElement> = new Map<string, DrawingElement>([
    ['path', { attributes: ['d'], draw: pathData }],
    ['circle', {
        attributes: ['cx', 'cy', 'r'],
        draw: (a) => shapePath<'circle'>({ kind: 'circle', cx: numberOf(a, 'cx', 0), cy: numberOf(a, 'cy', 0), r: numberOf(a, 'r') }),
    }],
    ['ellipse', {
        attributes: ['cx', 'cy', 'rx', 'ry'],
        draw: (a) => shapePath<'ellipse'>({
            kind: 'ellipse', cx: numberOf(a, 'cx', 0), cy: numberOf(a, 'cy', 0), rx: numberOf(a, 'rx'), ry: numberOf(a, 'ry'),
        }),
    }],
    ['rect', {
        attributes: ['x', 'y', 'width', 'height', 'rx', 'ry'],
        draw: (a) => {
            const rx = a.has('rx') ? numberOf(a, 'rx') : (a.has('ry') ? numberOf(a, 'ry') : 0);
            const ry = a.has('ry') ? numberOf(a, 'ry') : rx;
            const shape: Shape = {
                kind: 'rect', x: numberOf(a, 'x', 0), y: numberOf(a, 'y', 0), width: numberOf(a, 'width'), height: numberOf(a, 'height'), rx, ry,
            };
            return shapePath<'rect'>(shape);
        },
    }],
    ['line', {
        attributes: ['x1', 'y1', 'x2', 'y2'],
        draw: (a) => shapePath<'line'>({
            kind: 'line', x1: numberOf(a, 'x1', 0), y1: numberOf(a, 'y1', 0), x2: numberOf(a, 'x2', 0), y2: numberOf(a, 'y2', 0),
        }),
    }],
    ['polyline', { attributes: ['points'], draw: (a) => shapePath<'polyline'>({ kind: 'polyline', points: pointsOf(a) }) }],
    ['polygon', { attributes: ['points'], draw: (a) => shapePath<'polygon'>({ kind: 'polygon', points: pointsOf(a) }) }],
]);

/** A circle filled with the drawing's colour and small enough for the stroke to cover it whole. */
const isDot = (name: string, attributes: Attributes): boolean =>
    name === 'circle' && attributes.get('fill') === 'currentColor' && numberOf(attributes, 'r') <= 1;

export const isDrawingElement = (name: string): boolean => ELEMENTS.has(name);

/** The path data that draws an element; an element or an attribute an icon has no place for is refused. */
export function elementPath(name: string, attributes: Attributes): string {
    const element = ELEMENTS.get(name);
    if (element === undefined) {
        throw new DrawingError(`<${name}> has no place in an icon`);
    }
    const foreign = [...attributes.keys()]
        .filter((attribute) => !element.attributes.includes(attribute) && !(attribute === 'fill' && isDot(name, attributes)));
    if (foreign.length > 0) {
        throw new DrawingError(`<${name}> carries ${foreign.join(', ')}, which an icon's drawing may not`);
    }
    return element.draw(attributes);
}
