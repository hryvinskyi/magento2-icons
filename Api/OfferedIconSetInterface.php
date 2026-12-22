<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;

/**
 * An icon set as the catalogue offers it to a person: under a name to read, with the words its icons are found by
 *
 * @api
 */
interface OfferedIconSetInterface
{
    /**
     * Get the set's name, in the language of the request
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * Get the set's icons, each with the words besides its name that it is found by
     *
     * @return array<array-key, list<string>> Icon name → its tags; PHP keeps a name of digits only as a number
     * @throws InvalidGlyphDataException When the set's names cannot be read
     */
    public function getIcons(): array;
}
