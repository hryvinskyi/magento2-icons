<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Fake;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Model\GlyphFileReaderInterface;

/**
 * Glyph data files held in memory by file id; a file id it does not hold cannot be read
 *
 * @phpstan-type GlyphFile array{glyphs: array<string, non-empty-list<string>>, aliases: array<string, string>}
 */
class GlyphFiles implements GlyphFileReaderInterface
{
    /**
     * The file ids read, in order
     *
     * @var list<string>
     */
    public array $reads = [];

    /**
     * @param array<string, GlyphFile> $files
     */
    public function __construct(private readonly array $files)
    {
    }

    /**
     * @inheritDoc
     */
    public function read(string $fileId): array
    {
        $this->reads[] = $fileId;

        return $this->files[$fileId] ?? throw new InvalidGlyphDataException(sprintf('No file %s.', $fileId));
    }
}
