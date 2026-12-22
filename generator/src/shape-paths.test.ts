/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Every drawing element Lucide uses besides `<path>` becomes path data that draws the same shape.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { shapePath } from './shape-paths.ts';

describe('a shape as path data', () => {
    it('draws a circle as two half arcs from its left edge', () => {
        assert.equal(shapePath({ kind: 'circle', cx: 12, cy: 12, r: 10 }), 'M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0Z');
    });

    it('draws an ellipse with its two radii', () => {
        assert.equal(shapePath({ kind: 'ellipse', cx: 12, cy: 5, rx: 9, ry: 3 }), 'M3 5a9 3 0 1 0 18 0a9 3 0 1 0 -18 0Z');
    });

    it('draws a rectangle without a corner radius as four straight sides', () => {
        assert.equal(
            shapePath({ kind: 'rect', x: 3, y: 4, width: 18, height: 16, rx: 0, ry: 0 }),
            'M3 4h18v16h-18Z',
        );
    });

    it('rounds a rectangle\'s corners, and takes the one radius given for both', () => {
        assert.equal(
            shapePath({ kind: 'rect', x: 2, y: 4, width: 20, height: 16, rx: 2, ry: 2 }),
            'M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-16a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2Z',
        );
    });

    it('keeps a corner radius within half the rectangle\'s side', () => {
        assert.equal(
            shapePath({ kind: 'rect', x: 0, y: 0, width: 4, height: 10, rx: 5, ry: 5 }),
            'M2 0h0a2 5 0 0 1 2 5v0a2 5 0 0 1 -2 5h0a2 5 0 0 1 -2 -5v0a2 5 0 0 1 2 -5Z',
        );
    });

    it('draws a line from its first point to its second', () => {
        assert.equal(shapePath({ kind: 'line', x1: 4, y1: 12, x2: 20, y2: 12.5 }), 'M4 12L20 12.5');
    });

    it('draws a polyline open and a polygon closed, through every point', () => {
        const points = [[3, 6], [9, 12], [3, 18]] as const;
        assert.equal(shapePath({ kind: 'polyline', points }), 'M3 6L9 12L3 18');
        assert.equal(shapePath({ kind: 'polygon', points }), 'M3 6L9 12L3 18Z');
    });

    it('writes at most three decimals and never a negative zero', () => {
        assert.equal(shapePath({ kind: 'line', x1: 1 / 3, y1: -0, x2: 2.50001, y2: 7 }), 'M0.333 0L2.5 7');
    });
});
