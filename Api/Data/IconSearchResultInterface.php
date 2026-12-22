<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Api\Data;

/**
 * One page of found icons
 *
 * @api
 */
interface IconSearchResultInterface
{
    /**
     * Get the names of this page, in order
     *
     * @return list<string>
     */
    public function getNames(): array;

    /**
     * Get how many icons were found in all
     *
     * @return int
     */
    public function getTotal(): int;
}
