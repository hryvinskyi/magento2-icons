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
 * The glyphs a page prints once for its browser code: only those modules declare for the area, never a whole set
 *
 * A module declares the names its pages draw as items of the `names` argument of the implementation, in the area's
 * `di.xml` (`etc/adminhtml/di.xml` for admin pages): an item per set code holding an item per name. An area's array
 * argument replaces the global one, so declarations live in area files only. Names known only at run time come from
 * the `providers` argument (`GlyphNamesProviderInterface`).
 *
 * @api
 */
interface PageGlyphsInterface
{
    /**
     * Get the declared glyphs, by set code and then by name, each under the name it was declared by
     *
     * A name its set does not hold is left out and logged, so the page draws its fallback; a set none of whose names
     * it holds is left out.
     *
     * @return array<string, array{viewBox: string, glyphs: array<string, non-empty-list<string>>}>
     * @throws UnknownIconSetException When a name is declared for a set no module pooled
     * @throws InvalidGlyphDataException When a set's data cannot be read
     */
    public function getGlyphs(): array;
}
