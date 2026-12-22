<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api;

use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;

/**
 * The icon sets every module draws from, by code
 *
 * The pool is the `sets` array argument of its implementation in `di.xml`, an item per set named after its code. A
 * module adds a set with an item of its own; it adds glyphs to a set with an item in that set's `files` argument.
 * The package's own sets are `material-symbols-outlined`, `material-symbols-filled` and `lucide`.
 *
 * @api
 */
interface IconSetPoolInterface
{
    /**
     * Get the set of this code
     *
     * @param string $code
     * @return IconSetInterface
     * @throws UnknownIconSetException When no set has this code
     */
    public function get(string $code): IconSetInterface;
}
