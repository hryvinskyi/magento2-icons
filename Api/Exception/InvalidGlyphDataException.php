<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api\Exception;

/**
 * Glyph data that cannot be read
 *
 * A file that cannot be found, read or decoded, one that is not named glyphs of path data and aliases, one that is not
 * icon names with their tags, or two files of one set that disagree.
 *
 * @api
 */
class InvalidGlyphDataException extends \UnexpectedValueException
{
}
