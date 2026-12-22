/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The shapes an icon file may draw besides `<path>`, each turned into path data that draws the same outline, so a
 * glyph is only ever a list of path data strings.
 *
 * Numbers are written with at most three decimals, without trailing zeros and never as a negative zero, so the same
 * shape always gives the same text.
 */

export type Point = readonly [number, number];

export type Shape =
    | { readonly kind: 'circle'; readonly cx: number; readonly cy: number; readonly r: number }
    | { readonly kind: 'ellipse'; readonly cx: number; readonly cy: number; readonly rx: number; readonly ry: number }
    | {
        readonly kind: 'rect';
        readonly x: number;
        readonly y: number;
        readonly width: number;
        readonly height: number;
        readonly rx: number;
        readonly ry: number;
    }
    | { readonly kind: 'line'; readonly x1: number; readonly y1: number; readonly x2: number; readonly y2: number }
    | { readonly kind: 'polyline'; readonly points: readonly Point[] }
    | { readonly kind: 'polygon'; readonly points: readonly Point[] };

type ShapeOf<K extends Shape['kind']> = Extract<Shape, { readonly kind: K }>;

/** A number as path data writes it. */
export function num(value: number): string {
    const rounded = Number(value.toFixed(3));
    return Object.is(rounded, -0) ? '0' : String(rounded);
}

const ellipse = (cx: number, cy: number, rx: number, ry: number): string =>
    `M${num(cx - rx)} ${num(cy)}a${num(rx)} ${num(ry)} 0 1 0 ${num(2 * rx)} 0a${num(rx)} ${num(ry)} 0 1 0 ${num(-2 * rx)} 0Z`;

function rect({ x, y, width, height, rx: askedRx, ry: askedRy }: ShapeOf<'rect'>): string {
    const rx = Math.min(askedRx, width / 2);
    const ry = Math.min(askedRy, height / 2);
    if (rx <= 0 || ry <= 0) {
        return `M${num(x)} ${num(y)}h${num(width)}v${num(height)}h${num(-width)}Z`;
    }
    const corner = (dx: number, dy: number): string => `a${num(rx)} ${num(ry)} 0 0 1 ${num(dx)} ${num(dy)}`;
    const across = width - 2 * rx;
    const down = height - 2 * ry;
    return `M${num(x + rx)} ${num(y)}h${num(across)}${corner(rx, ry)}v${num(down)}${corner(-rx, ry)}`
        + `h${num(-across)}${corner(-rx, -ry)}v${num(-down)}${corner(rx, -ry)}Z`;
}

const through = (points: readonly Point[]): string =>
    points.map(([px, py], index) => `${index === 0 ? 'M' : 'L'}${num(px)} ${num(py)}`).join('');

const DRAW: { readonly [K in Shape['kind']]: (shape: ShapeOf<K>) => string } = {
    circle: ({ cx, cy, r }) => ellipse(cx, cy, r, r),
    ellipse: ({ cx, cy, rx, ry }) => ellipse(cx, cy, rx, ry),
    rect,
    line: ({ x1, y1, x2, y2 }) => `M${num(x1)} ${num(y1)}L${num(x2)} ${num(y2)}`,
    polyline: ({ points }) => through(points),
    polygon: ({ points }) => `${through(points)}Z`,
};

/** The path data that draws the shape. */
export function shapePath<K extends Shape['kind']>(shape: ShapeOf<K>): string {
    const draw: (shape: ShapeOf<K>) => string = DRAW[shape.kind];
    return draw(shape);
}
