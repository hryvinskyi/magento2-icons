<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;

/**
 * Reads one file of icon names, found by its file id (`Vendor_Module::path/inside/the/module.json`)
 *
 * The file is JSON: `{"names": {"<icon name>": ["<tag>", …]}}`; any other member is ignored.
 */
interface IconNamesReaderInterface
{
    /**
     * Read a file of icon names
     *
     * @param string $fileId
     * @return array<array-key, list<string>> Icon name → its tags; PHP keeps a name of digits only as a number
     * @throws InvalidGlyphDataException When the file cannot be found, read or decoded, or does not hold icon names
     */
    public function read(string $fileId): array;
}
