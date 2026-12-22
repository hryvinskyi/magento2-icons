<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Fake;

use Hryvinskyi\Icons\Api\OfferedIconSetInterface;

/**
 * An offered set a test lays out: its label and its icons with their tags
 */
class OfferedIcons implements OfferedIconSetInterface
{
    /**
     * @param array<array-key, list<string>> $icons Icon name → its tags
     * @param string $label
     */
    public function __construct(private readonly array $icons, private readonly string $label = 'Test icons')
    {
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getIcons(): array
    {
        return $this->icons;
    }
}
