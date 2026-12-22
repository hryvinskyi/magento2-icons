<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Fake;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Model\ModuleJsonReaderInterface;

/**
 * Decoded data files held in memory by file id; a file id it does not hold cannot be read
 */
class ModuleJson implements ModuleJsonReaderInterface
{
    /**
     * @param array<string, array<array-key, mixed>> $files
     */
    public function __construct(private readonly array $files)
    {
    }

    /**
     * @inheritDoc
     */
    public function read(string $fileId): array
    {
        return $this->files[$fileId] ?? throw new InvalidGlyphDataException(sprintf('No file %s.', $fileId));
    }
}
