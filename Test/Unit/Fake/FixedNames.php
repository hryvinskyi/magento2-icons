<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Fake;

use Hryvinskyi\Icons\Api\GlyphNamesProviderInterface;

/**
 * Glyph names a test gives, as a module's provider would at run time
 */
class FixedNames implements GlyphNamesProviderInterface
{
    /**
     * @param array<string, list<string>> $names Set code → names
     */
    public function __construct(private readonly array $names)
    {
    }

    /**
     * @inheritDoc
     */
    public function getNames(): array
    {
        return $this->names;
    }
}
