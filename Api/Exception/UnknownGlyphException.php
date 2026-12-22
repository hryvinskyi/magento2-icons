<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api\Exception;

/**
 * A glyph name a set holds neither as a glyph nor as an alias
 *
 * @api
 */
class UnknownGlyphException extends \InvalidArgumentException
{
}
