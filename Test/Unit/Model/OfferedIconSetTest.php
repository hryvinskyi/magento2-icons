<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Model;

use Hryvinskyi\Icons\Model\OfferedIconSet;
use Hryvinskyi\Icons\Test\Unit\Fake\NamesFiles;
use PHPUnit\Framework\TestCase;

/**
 * An offered set holds the icons of all its names files; an icon two files name has the tags of both
 */
class OfferedIconSetTest extends TestCase
{
    /**
     * @return void
     */
    public function testIconsOfAllFilesWithTheTagsOfEach(): void
    {
        $set = new OfferedIconSet(
            new NamesFiles([
                'A_Module::names.json' => ['sell' => ['price'], '123' => []],
                'B_Module::names.json' => ['sell' => ['price', 'offer'], '123' => ['digits'], 'logo' => []],
            ]),
            'Test icons',
            ['icons' => 'A_Module::names.json', 'extra' => 'B_Module::names.json']
        );

        self::assertSame(
            ['sell' => ['price', 'offer'], '123' => ['digits'], 'logo' => []],
            $set->getIcons()
        );
    }
}
