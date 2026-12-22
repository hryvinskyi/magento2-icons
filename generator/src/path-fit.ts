/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Moves and scales path data from the view box it is drawn in into another one of the same proportions, so that it
 * draws the same picture there. Absolute coordinates move and scale, relative ones only scale; an arc's radii scale and
 * its rotation and flags stay. A path that begins with a relative move begins at that point of the box.
 */
import { num } from './shape-paths.ts';

/** What an argument of a command is: a coordinate across, one down, a length, or a value the box does not change. */
type Kind = 'x' | 'y' | 'length' | 'angle' | 'flag';

interface Argument {
    readonly kind: Kind;
    readonly value: number;
}

interface Fit {
    readonly scale: number;
    readonly right: number;
    readonly down: number;
}

const COMMANDS: ReadonlyMap<string, readonly Kind[]> = new Map<string, readonly Kind[]>([
    ['M', ['x', 'y']],
    ['L', ['x', 'y']],
    ['H', ['x']],
    ['V', ['y']],
    ['C', ['x', 'y', 'x', 'y', 'x', 'y']],
    ['S', ['x', 'y', 'x', 'y']],
    ['Q', ['x', 'y', 'x', 'y']],
    ['T', ['x', 'y']],
    ['A', ['length', 'length', 'angle', 'flag', 'flag', 'x', 'y']],
    ['Z', []],
]);

const COMMAND = /([A-Za-z])([^A-DF-Za-df-z]*)/g;
const NUMBER = /^[\s,]*([+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?)/;
const FLAG = /^[\s,]*([01])/;

function boxOf(text: string): readonly [number, number, number, number] {
    const [x, y, width, height] = text.trim().split(/[\s,]+/).map(Number);
    if (x === undefined || y === undefined || width === undefined || height === undefined || !(width > 0) || !(height > 0)) {
        throw new Error(`"${text}" is not a view box`);
    }
    return [x, y, width, height];
}

function fitOf(from: string, to: string): Fit {
    const [fromX, fromY, fromWidth, fromHeight] = boxOf(from);
    const [toX, toY, toWidth, toHeight] = boxOf(to);
    const scale = toWidth / fromWidth;
    if (scale !== toHeight / fromHeight) {
        throw new Error(`the boxes "${from}" and "${to}" have not the same proportions`);
    }
    return { scale, right: toX - fromX * scale, down: toY - fromY * scale };
}

/** Reads the arguments of a command, as many rounds of them as are written. */
function roundsOf(letter: string, kinds: readonly Kind[], text: string): readonly (readonly Argument[])[] {
    const broken = (): Error => new Error(`"${letter}${text}" is not a whole command of path data`);
    const rounds: Argument[][] = [];
    let rest = text;
    while (rest.trim() !== '' || rounds.length === 0) {
        const round = kinds.map((kind) => {
            const found = (kind === 'flag' ? FLAG : NUMBER).exec(rest);
            if (found?.[1] === undefined) {
                throw broken();
            }
            rest = rest.slice(found[0].length);
            return { kind, value: Number(found[1]) };
        });
        rounds.push(round);
        if (round.length === 0 && rest.trim() !== '') {
            throw broken();
        }
    }
    return rounds;
}

const FITTED: { readonly [K in Kind]: (value: number, fit: Fit, absolute: boolean) => number } = {
    x: (value, fit, absolute) => value * fit.scale + (absolute ? fit.right : 0),
    y: (value, fit, absolute) => value * fit.scale + (absolute ? fit.down : 0),
    length: (value, fit) => value * fit.scale,
    angle: (value) => value,
    flag: (value) => value,
};

/** A command as path data writes it: a space between two numbers, unless the sign of the second one parts them. */
function commandText(letter: string, rounds: readonly (readonly Argument[])[], fit: Fit): string {
    const absolute = letter === letter.toUpperCase();
    return letter + rounds.flat()
        .map(({ kind, value }) => num(FITTED[kind](value, fit, absolute)))
        .map((text, index) => (index === 0 || text.startsWith('-') ? text : ` ${text}`))
        .join('');
}

/** The path data `d`, drawn in the box `from`, as it is drawn in the box `to`. */
export function fitPath(d: string, from: string, to: string): string {
    const fit = fitOf(from, to);
    let fitted = '';
    let read = 0;
    for (const [whole, letter = '', text = ''] of d.matchAll(COMMAND)) {
        const kinds = COMMANDS.get(letter.toUpperCase());
        if (kinds === undefined || (read === 0 && letter.toUpperCase() !== 'M')) {
            break;
        }
        const rounds = roundsOf(letter, kinds, text);
        const [first = [], ...others] = rounds;
        fitted += read === 0 && letter === 'm'
            ? commandText('M', [first], fit) + (others.length === 0 ? '' : commandText('l', others, fit))
            : commandText(letter, rounds, fit);
        read += whole.length;
    }
    if (read === 0 || read !== d.length) {
        throw new Error(`"${d.slice(read)}" is not path data`);
    }
    return fitted;
}
