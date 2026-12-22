<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api;

/**
 * The icons a person may choose from, by set, found by words
 *
 * A set is offered when it is an item of the `sets` argument of the implementation in `di.xml`. The drawing of a found
 * name comes from the set of that code (`IconSetPoolInterface`).
 *
 * @api
 */
interface IconCatalogueInterface
{
    /**
     * Get the offered sets, in the order a screen offers them
     *
     * @return array<string, string> Set code => the name a person reads
     */
    public function sets(): array;

    /**
     * Find icons of a set
     *
     * Every word has to be found in the icon's name or its tags; no words finds all. An icon whose name starts with
     * the words comes before one that holds them, and that before one with them in its tags; then by name.
     *
     * @param string $set
     * @param string $words
     * @param int $offset How many found icons to skip
     * @param int $limit The most names to answer
     * @return Data\IconSearchResultInterface
     * @throws \Hryvinskyi\Icons\Api\Exception\UnknownIconSetException When the set is not offered
     * @throws \Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException When the set's names cannot be read
     */
    public function search(string $set, string $words, int $offset, int $limit): Data\IconSearchResultInterface;
}
