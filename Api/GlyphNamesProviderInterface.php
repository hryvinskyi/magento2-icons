<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api;

/**
 * Glyph names a page must hold that are known only at run time, such as the icons a merchant may pick
 *
 * A module adds its provider as an item of the `providers` argument of the page glyphs, in the area's `di.xml`.
 *
 * @api
 */
interface GlyphNamesProviderInterface
{
    /**
     * Get the names, by the code of the set they are drawn from
     *
     * @return array<string, list<string>>
     */
    public function getNames(): array;
}
