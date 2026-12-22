<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Api\Exception\UnknownGlyphException;

/**
 * A family of glyphs drawn the same way: in one view box, with the same SVG presentation attributes
 *
 * A glyph is one or more SVG path data strings. A set answers for a glyph by its own name and by each alias of it, a
 * name the set keeps for a glyph its source publishes under another one.
 *
 * @api
 */
interface IconSetInterface
{
    /**
     * The form of a glyph name or alias: lower-case words of letters and digits joined by `_` or `-`
     */
    public const NAME_PATTERN = '/^[a-z0-9]+(?:[_-][a-z0-9]+)*$/';

    /**
     * The characters SVG path data is written in; a path holding anything else is refused
     */
    public const PATH_PATTERN = '/^[MmLlHhVvCcSsQqTtAaZz0-9eE.,\s+-]+$/';

    /**
     * Get the code the set is pooled under
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Get the view box every glyph of the set is drawn in (`min-x min-y width height`)
     *
     * @return string
     */
    public function getViewBox(): string;

    /**
     * Get the SVG presentation attributes every glyph of the set is drawn with, by name (`fill` => `currentColor`)
     *
     * @return array<string, string>
     */
    public function getAttributes(): array;

    /**
     * Whether the set holds a glyph of this name, or an alias of this name
     *
     * @param string $name
     * @return bool
     * @throws InvalidGlyphDataException When the set's data cannot be read
     */
    public function hasGlyph(string $name): bool;

    /**
     * Get the path data of the glyph of this name or alias
     *
     * @param string $name
     * @return non-empty-list<string>
     * @throws UnknownGlyphException When the set holds no glyph of this name
     * @throws InvalidGlyphDataException When the set's data cannot be read
     */
    public function getPaths(string $name): array;
}
