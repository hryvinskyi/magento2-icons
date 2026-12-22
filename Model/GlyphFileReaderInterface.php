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
 * Reads one glyph data file, found by its file id (`Vendor_Module::path/inside/the/module.json`)
 *
 * The file is JSON: `{"glyphs": {"<name>": ["<path data>", …]}, "aliases": {"<alias>": "<name>"}}`; `aliases` may be
 * left out and any other member is ignored. PHP keeps a name of digits only (`123`) as a number, so a name taken from
 * the keys is made text again before it is used as a name.
 */
interface GlyphFileReaderInterface
{
    /**
     * Read a glyph data file
     *
     * @param string $fileId
     * @return array{glyphs: array<array-key, non-empty-list<string>>, aliases: array<array-key, string>}
     * @throws InvalidGlyphDataException When the file cannot be found, read or decoded, or is not glyph data
     */
    public function read(string $fileId): array;
}
