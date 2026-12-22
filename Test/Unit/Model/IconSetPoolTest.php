<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Model;

use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;
use Hryvinskyi\Icons\Model\IconSet;
use Hryvinskyi\Icons\Model\IconSetPool;
use Hryvinskyi\Icons\Test\Unit\Fake\GlyphFiles;
use PHPUnit\Framework\TestCase;

/**
 * A set is found by the code it is pooled under; a code no set has fails naming it, and so does a pooled item that is
 * not a set
 */
class IconSetPoolTest extends TestCase
{
    /**
     * @return void
     */
    public function testUnknownCodeFails(): void
    {
        $pool = new IconSetPool(['known' => new IconSet(new GlyphFiles([]), 'known', '0 0 24 24')]);

        $this->expectException(UnknownIconSetException::class);
        $this->expectExceptionMessage('"unknown"');

        $pool->get('unknown');
    }

    /**
     * @return void
     */
    public function testItemThatIsNoSetFails(): void
    {
        $pool = new IconSetPool(['broken' => new \stdClass()]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"broken"');

        $pool->get('broken');
    }
}
