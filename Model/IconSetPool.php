<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;
use Hryvinskyi\Icons\Api\IconSetInterface;
use Hryvinskyi\Icons\Api\IconSetPoolInterface;

/**
 * The sets of the `sets` argument, by the item name they are pooled under
 */
class IconSetPool implements IconSetPoolInterface
{
    /**
     * @param array<string,object> $sets Set code → the set; an item that is not a set fails when it is asked for
     */
    public function __construct(private readonly array $sets = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function get(string $code): IconSetInterface
    {
        $set = $this->sets[$code] ?? throw new UnknownIconSetException(
            sprintf('No icon set has the code "%s".', $code)
        );
        if (!$set instanceof IconSetInterface) {
            throw new \LogicException(sprintf(
                'The icon set pooled as "%s" is a %s, not an %s.',
                $code,
                get_debug_type($set),
                IconSetInterface::class
            ));
        }

        return $set;
    }
}
