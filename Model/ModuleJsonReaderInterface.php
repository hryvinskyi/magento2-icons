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
 * Reads one JSON data file, found by its file id (`Vendor_Module::path/inside/the/module.json`)
 */
interface ModuleJsonReaderInterface
{
    /**
     * Read a data file
     *
     * @param string $fileId
     * @return array<array-key, mixed> The decoded content, nothing of it checked
     * @throws InvalidGlyphDataException When the file cannot be found, read or decoded, or holds a single value
     */
    public function read(string $fileId): array;
}
