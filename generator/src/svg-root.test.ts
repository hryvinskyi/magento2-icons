/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { it } from 'node:test';
import { DrawingError } from './drawing-elements.ts';
import { drawingOf } from './svg-drawing.ts';

for (const attribute of ['transform="scale(2)"', 'style="display:none"']) {
    it(`refuses ${attribute} on the SVG root even when the path itself is plain`, () => {
        const svg = `<svg viewBox="0 0 24 24" ${attribute}><path d="M5 12h14"/></svg>`;

        assert.throws(() => drawingOf(svg, '0 0 24 24'), DrawingError);
    });
}
