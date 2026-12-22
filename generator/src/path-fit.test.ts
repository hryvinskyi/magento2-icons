/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Moving and scaling path data from the box it is drawn in into another box of the same proportions: what is absolute
 * moves and scales, what is relative only scales, and an arc keeps its rotation and flags.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fitPath } from './path-fit.ts';

const FROM = '0 0 20 20';
const TO = '0 -960 960 960';

describe('fitting path data into another box', () => {
    it('moves and scales absolute coordinates, along one axis too', () => {
        assert.equal(fitPath('M5 10L10 5H20V0C1 2 3 4 5 6Z', FROM, TO), 'M240-480L480-720H960V-960C48-864 144-768 240-672Z');
    });

    it('only scales relative ones, but for the first point, which is counted from the corner of the box', () => {
        assert.equal(fitPath('m5 10 1 2h.5v-1l1-1z', FROM, TO), 'M240-480l48 96h24v-48l48-48z');
        assert.equal(fitPath('M5 10zm1 1', FROM, TO), 'M240-480zm48 48');
    });

    it('scales the radii of an arc and keeps its rotation and flags, written together or apart', () => {
        assert.equal(fitPath('M0 0a1 2 30 015 5A1 1 0 1 0 5 10', FROM, TO), 'M0-960a48 96 30 0 1 240 240A48 48 0 1 0 240-480');
    });

    it('refuses boxes of other proportions, and path data that breaks off', () => {
        assert.throws(() => fitPath('M0 0', '0 0 20 10', TO), /proportions/);
        assert.throws(() => fitPath('M0 0L5', FROM, TO), /L/);
        assert.throws(() => fitPath('5 5', FROM, TO), /5 5/);
    });
});
