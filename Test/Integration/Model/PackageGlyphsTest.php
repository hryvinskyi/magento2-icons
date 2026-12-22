<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Integration\Model;

use Hryvinskyi\Icons\Api\SvgIconRendererInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The package's own sets, as the container wires them, draw from the generated glyph data: a glyph and an alias of
 * each set print with that set's drawing attributes
 */
class PackageGlyphsTest extends TestCase
{
    /**
     * @return void
     */
    public function testEachPackagedSetDrawsAGlyphAndAnAlias(): void
    {
        $renderer = Bootstrap::getObjectManager()->get(SvgIconRendererInterface::class);
        self::assertInstanceOf(SvgIconRendererInterface::class, $renderer);

        $sell = $renderer->render('material-symbols-outlined', 'sell');
        self::assertStringContainsString('viewBox="0 -960 960 960"', $sell);
        self::assertStringContainsString('fill="currentColor"', $sell);
        self::assertSame($sell, $renderer->render('material-symbols-outlined', 'local_offer'));

        $error = $renderer->render('material-symbols-filled', 'error');
        self::assertStringContainsString('<path d="M', $error);
        self::assertNotSame($error, $renderer->render('material-symbols-outlined', 'error'));
        self::assertSame(
            $renderer->render('material-symbols-filled', 'do_not_disturb_on'),
            $renderer->render('material-symbols-filled', 'remove_circle')
        );

        $tag = $renderer->render('lucide', 'local_offer');
        self::assertStringContainsString('viewBox="0 0 24 24"', $tag);
        self::assertStringContainsString('stroke="currentColor"', $tag);
        self::assertSame($tag, $renderer->render('lucide', 'tag'));

        $add = $renderer->render('lucide', 'add');
        self::assertStringContainsString('<path d="M', $add);
        self::assertSame($renderer->render('lucide', 'plus'), $add);
    }
}
