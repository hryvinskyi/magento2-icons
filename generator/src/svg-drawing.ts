/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads the drawing out of a downloaded icon file, which is untrusted text: nothing in it is run or kept except the
 * geometry of its drawing elements (`elementPath`).
 *
 * The file must be one `<svg>` holding only drawing elements and comments, with no text. It must be drawn in the set's
 * view box or in one of the other boxes the set names for its source, from which the drawing is moved into the set's
 * (`fitPath`); a file without a `viewBox` is drawn in the box of its `width` and `height`. Each element becomes one path
 * data string, in document order.
 */
import { DrawingError, elementPath, isDrawingElement, type Attributes } from './drawing-elements.ts';
import { fitPath } from './path-fit.ts';

const COMMENT = /<!--[\s\S]*?-->/g;
const TAG = /<\s*(\/?)\s*([A-Za-z][\w:.-]*)((?:\s+[A-Za-z_:][\w:.-]*\s*=\s*"[^"<>]*")*)\s*(\/?)\s*>/g;
const ATTRIBUTE = /([A-Za-z_:][\w:.-]*)\s*=\s*"([^"]*)"/g;

function attributesOf(source: string): Attributes {
    const found = new Map<string, string>();
    for (const [, name, value] of source.matchAll(ATTRIBUTE)) {
        if (name !== undefined && value !== undefined) {
            found.set(name, value);
        }
    }
    return found;
}

const normalBox = (box: string): string => box.trim().split(/[\s,]+/).join(' ');

/** The box a file is drawn in: its `viewBox`, or its size when it has none; '' when it says neither. */
function boxOf(root: Attributes): string {
    const [width, height] = [root.get('width'), root.get('height')];
    return normalBox(root.get('viewBox') ?? (width === undefined || height === undefined ? '' : `0 0 ${width} ${height}`));
}

/** The path data in `viewBox` of every drawing element of an icon file drawn in it or in one of `otherBoxes`, in document order. */
export function drawingOf(svg: string, viewBox: string, otherBoxes: readonly string[] = []): readonly string[] {
    const setBox = normalBox(viewBox);
    const source = svg.replace(COMMENT, '');
    const paths: string[] = [];
    let rootOpened = false;
    let rootClosed = false;
    let openDrawing: string | null = null;
    let last = 0;
    let box = setBox;
    for (const match of source.matchAll(TAG)) {
        const [whole, closing, name, attributeSource = '', selfClosing] = match;
        if (name === undefined || closing === undefined || selfClosing === undefined) {
            continue;
        }
        if (source.slice(last, match.index).trim() !== '') {
            throw new DrawingError('the file holds text or markup that is not an element of an icon');
        }
        last = match.index + whole.length;
        if (name === 'svg') {
            if (closing === '/') {
                rootClosed = rootOpened && openDrawing === null;
                continue;
            }
            if (rootOpened) {
                throw new DrawingError('the file holds more than one <svg>');
            }
            rootOpened = true;
            const root = attributesOf(attributeSource);
            for (const attribute of ['transform', 'style']) {
                if (root.has(attribute)) {
                    throw new DrawingError(`<svg> carries ${attribute}, which an icon's drawing may not`);
                }
            }
            box = boxOf(root);
            if (box !== setBox && !otherBoxes.map(normalBox).includes(box)) {
                throw new DrawingError(`the file is drawn in the box "${box}", not the set's "${setBox}"`);
            }
            continue;
        }
        if (!isDrawingElement(name) || !rootOpened || rootClosed) {
            throw new DrawingError(`<${name}> has no place in an icon`);
        }
        if (closing === '/') {
            if (openDrawing !== name) {
                throw new DrawingError(`</${name}> closes nothing`);
            }
            openDrawing = null;
            continue;
        }
        if (openDrawing !== null) {
            throw new DrawingError(`<${name}> is drawn inside <${openDrawing}>`);
        }
        paths.push(elementPath(name, attributesOf(attributeSource)));
        openDrawing = selfClosing === '/' ? null : name;
    }
    if (source.slice(last).trim() !== '' || !rootClosed) {
        throw new DrawingError('the file is not one closed <svg>');
    }
    if (paths.length === 0) {
        throw new DrawingError('the file draws nothing');
    }
    return box === setBox ? paths : paths.map((path) => fitPath(path, box, setBox));
}
