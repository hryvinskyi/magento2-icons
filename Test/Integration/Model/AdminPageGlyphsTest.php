<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Integration\Model;

use Hryvinskyi\Icons\Api\PageGlyphsInterface;
use Hryvinskyi\Icons\Test\Unit\Fake\RecordingLogger;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Every glyph name the installed modules declare or provide for admin pages is one the icon sets hold, so no admin
 * page draws a fallback for a name a module meant
 */
#[AppArea('adminhtml')]
class AdminPageGlyphsTest extends TestCase
{
    /**
     * @return void
     */
    public function testEveryDeclaredNameHasAGlyph(): void
    {
        $logger = new RecordingLogger();
        $page = Bootstrap::getObjectManager()->create(PageGlyphsInterface::class, ['logger' => $logger]);
        self::assertInstanceOf(PageGlyphsInterface::class, $page);

        $glyphs = $page->getGlyphs();

        self::assertSame(
            ['sets printed' => true, 'names without a glyph' => []],
            [
                'sets printed' => $glyphs !== [],
                'names without a glyph' => array_map(
                    static fn (array $record): mixed => $record['context'],
                    $logger->records
                ),
            ]
        );
    }
}
