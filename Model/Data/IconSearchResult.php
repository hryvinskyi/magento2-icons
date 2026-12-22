<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model\Data;

use Hryvinskyi\Icons\Api\Data\IconSearchResultInterface;

/**
 * One page of found icons; it never holds more names than were found in all
 */
class IconSearchResult implements IconSearchResultInterface
{
    /**
     * @param list<string> $names
     * @param int $total
     * @throws \InvalidArgumentException When there are more names than were found
     */
    public function __construct(private readonly array $names, private readonly int $total)
    {
        if ($total < count($names)) {
            throw new \InvalidArgumentException(
                sprintf('A page of %d icons cannot come from %d found ones.', count($names), $total)
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function getNames(): array
    {
        return $this->names;
    }

    /**
     * @inheritDoc
     */
    public function getTotal(): int
    {
        return $this->total;
    }
}
