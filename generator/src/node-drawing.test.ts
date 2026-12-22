/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reading an icon that comes as a list of elements (`[["path", {"d": "…"}], …]`): the same shapes as in an SVG file are
 * kept, and anything else is refused.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { DrawingError } from './drawing-elements.ts';
import { drawingOfNodes } from './node-drawing.ts';

describe('the drawing of a list of elements', () => {
    it('is the path data of every element in order', () => {
        assert.deepEqual(
            drawingOfNodes([['path', { d: 'M3 9h18' }], ['circle', { cx: '12', cy: '12', r: '.5', fill: 'currentColor' }]]),
            ['M3 9h18', 'M11.5 12a0.5 0.5 0 1 0 1 0a0.5 0.5 0 1 0 -1 0Z'],
        );
    });

    it('refuses an element with children, one that is no shape, a shape that is moved, and an icon that draws nothing', () => {
        for (const nodes of [
            [['path', { d: 'M1 1h2' }, [['path', { d: 'M1 1h2' }]]]],
            [['g', {}]],
            [['constructor', {}]],
            [['path', { d: 'M1 1h2', transform: 'scale(2)' }]],
            [['path', { d: 5 }]],
            [],
            'M1 1h2',
        ]) {
            assert.throws(() => drawingOfNodes(nodes), DrawingError, JSON.stringify(nodes));
        }
    });
});
