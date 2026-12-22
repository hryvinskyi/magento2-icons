/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reading a downloaded SVG file: only the geometry of its drawing elements is kept, in their order; anything else that
 * could change the drawing, or that has no place in an icon, is refused.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { DrawingError } from './drawing-elements.ts';
import { drawingOf } from './svg-drawing.ts';

const MATERIAL_BOX = '0 -960 960 960';
const LUCIDE_BOX = '0 0 24 24';

const lucide = (body: string): string =>
    '<!-- @license lucide-static v1.89.0 - ISC -->\n<svg\n  class="lucide lucide-x"\n  xmlns="http://www.w3.org/2000/svg"\n'
    + '  width="24"\n  height="24"\n  viewBox="0 0 24 24"\n  fill="none"\n  stroke="currentColor"\n  stroke-width="2"\n'
    + `  stroke-linecap="round"\n  stroke-linejoin="round"\n>\n${body}\n</svg>\n`;

describe('the drawing of a downloaded icon file', () => {
    it('is the path data of a Material Symbols file', () => {
        const file = '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 -960 960 960">'
            + '<path d="M450-450H200v-60h250v-250h60v250h250v60H510v250h-60v-250Z"/></svg>';

        assert.deepEqual(drawingOf(file, MATERIAL_BOX), ['M450-450H200v-60h250v-250h60v250h250v60H510v250h-60v-250Z']);
    });

    it('is every drawing element of a Lucide file in order, shapes turned into path data', () => {
        const file = lucide('  <path d="M3 9h18" />\n  <circle cx="12" cy="12" r="10" />\n  <rect x="3" y="4" width="18" height="16" />');

        assert.deepEqual(drawingOf(file, LUCIDE_BOX), [
            'M3 9h18',
            'M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0Z',
            'M3 4h18v16h-18Z',
        ]);
    });

    it('takes a rectangle\'s one corner radius for both corners\' radii', () => {
        assert.deepEqual(
            drawingOf(lucide('<rect width="20" height="16" x="2" y="4" rx="2" />'), LUCIDE_BOX),
            ['M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-16a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2Z'],
        );
    });

    it('refuses an element an icon has no place for', () => {
        for (const element of ['<g><path d="M1 1h2"/></g>', '<script>x</script>', '<use href="#a"/>', '<image href="x.png"/>']) {
            assert.throws(() => drawingOf(lucide(element), LUCIDE_BOX), DrawingError, element);
        }
    });

    it('keeps a filled dot no wider than the stroke as its outline, which the stroke covers whole', () => {
        assert.deepEqual(
            drawingOf(lucide('<circle cx="7.5" cy="7.5" r=".5" fill="currentColor" />'), LUCIDE_BOX),
            ['M7 7.5a0.5 0.5 0 1 0 1 0a0.5 0.5 0 1 0 -1 0Z'],
        );
        assert.throws(() => drawingOf(lucide('<circle cx="12" cy="12" r="4" fill="currentColor" />'), LUCIDE_BOX), DrawingError);
        assert.throws(() => drawingOf(lucide('<path d="M1 1h2" fill="currentColor" />'), LUCIDE_BOX), DrawingError);
    });

    it('refuses a drawing element that is moved, or styled to draw differently', () => {
        assert.throws(() => drawingOf(lucide('<path d="M1 1h2" transform="scale(2)"/>'), LUCIDE_BOX), DrawingError);
        assert.throws(() => drawingOf(lucide('<path d="M1 1h2" style="display:none"/>'), LUCIDE_BOX), DrawingError);
    });

    it('refuses path data outside the path alphabet, and a number that is not one', () => {
        assert.throws(() => drawingOf(lucide('<path d="M1 1h2&quot;/><script>"/>'), LUCIDE_BOX), DrawingError);
        assert.throws(() => drawingOf(lucide('<circle cx="12" cy="calc(1)" r="2"/>'), LUCIDE_BOX), DrawingError);
    });

    it('is moved into the set\'s box from another box the set names, which without a viewBox is the size of the file', () => {
        const others = ['0 96 960 960', '0 0 20 20'];
        const body = '<path d="M480 576h10"/></svg>';

        assert.deepEqual(drawingOf(`<svg viewBox="0 96 960 960" width="20" height="20">${body}`, MATERIAL_BOX, others), ['M480-480h10']);
        assert.deepEqual(drawingOf('<svg height="20" width="20"><path d="M10 10h1"/></svg>', MATERIAL_BOX, others), ['M480-480h48']);
        assert.throws(() => drawingOf(`<svg viewBox="0 0 48 48">${body}`, MATERIAL_BOX, others), DrawingError);
        assert.throws(() => drawingOf(`<svg>${body}`, MATERIAL_BOX, others), DrawingError);
    });

    it('refuses a file drawn in another box than its set\'s, and one that draws nothing', () => {
        assert.throws(() => drawingOf(lucide('<path d="M1 1h2"/>'), MATERIAL_BOX), DrawingError);
        assert.throws(() => drawingOf(lucide(''), LUCIDE_BOX), DrawingError);
    });
});
