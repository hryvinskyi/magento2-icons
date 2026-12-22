<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;

/**
 * A glyph printed into a server-rendered page as inline SVG
 *
 * The markup is one `<svg>` in the set's view box with the set's presentation attributes and one `<path>` per path
 * string. Without a label the glyph is decorative, hidden from assistive technology (`aria-hidden="true"`); with one
 * it is an image announced by it (`role="img"`, `aria-label`). It is never focusable. The class and the label are
 * escaped.
 *
 * @api
 */
interface SvgIconRendererInterface
{
    /**
     * Render a glyph of a set
     *
     * @param string $setCode
     * @param string $name A glyph name or alias of the set
     * @param string $class The `class` attribute; left out when empty
     * @param string $label The accessible name; empty for a decorative glyph
     * @return string The SVG markup; '' when the set holds no glyph of this name
     * @throws UnknownIconSetException When no set has the code
     * @throws InvalidGlyphDataException When the set's data cannot be read
     */
    public function render(string $setCode, string $name, string $class = '', string $label = ''): string;
}
