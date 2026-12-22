<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Model\Data;

use Hryvinskyi\Icons\Model\Data\IconSearchResult;
use PHPUnit\Framework\TestCase;

/**
 * A page of found icons never holds more names than were found in all
 */
class IconSearchResultTest extends TestCase
{
    /**
     * @return void
     */
    public function testMoreNamesThanWereFoundIsRefused(): void
    {
        self::assertSame(2, (new IconSearchResult(['add', 'sell'], 2))->getTotal());

        $this->expectException(\InvalidArgumentException::class);

        new IconSearchResult(['add', 'sell'], 1);
    }
}
