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
use Hryvinskyi\Icons\Model\SvgIconRenderer;
use Hryvinskyi\Icons\Test\Unit\Fake\EscaperFake;
use Hryvinskyi\Icons\Test\Unit\Fake\GlyphFiles;
use PHPUnit\Framework\TestCase;

/**
 * A glyph is printed as one SVG in its set's box and drawing attributes, a path per path string, decorative unless
 * labelled; what the caller gives is escaped; a name the set lacks prints nothing, a set nobody pooled fails
 */
class SvgIconRendererTest extends TestCase
{
    /**
     * @return void
     */
    public function testDecorativeGlyph(): void
    {
        self::assertSame(
            '<svg class="mm__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24"'
            . ' fill="none" stroke="currentColor" aria-hidden="true" focusable="false">'
            . '<path d="M3 9h18"/><path d="M2 12a10 10 0 1 0 20 0Z"/></svg>',
            $this->renderer()->render('outline', 'local_offer', 'mm__icon')
        );
    }

    /**
     * @return void
     */
    public function testLabelledGlyphIsAnImageWithoutAClassWhenNoneIsGiven(): void
    {
        self::assertSame(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none"'
            . ' stroke="currentColor" role="img" aria-label="On sale" focusable="false">'
            . '<path d="M3 9h18"/><path d="M2 12a10 10 0 1 0 20 0Z"/></svg>',
            $this->renderer()->render('outline', 'tag', '', 'On sale')
        );
    }

    /**
     * @return void
     */
    public function testCallersTextIsEscaped(): void
    {
        $svg = $this->renderer()->render('outline', 'tag', '"><script>', '"><b>&');

        self::assertStringNotContainsString('<script>', $svg);
        self::assertStringNotContainsString('<b>', $svg);
        self::assertStringContainsString('aria-label="&quot;&gt;&lt;b&gt;&amp;"', $svg);
    }

    /**
     * @return void
     */
    public function testGlyphTheSetLacksPrintsNothing(): void
    {
        self::assertSame('', $this->renderer()->render('outline', 'no_such_glyph', 'mm__icon'));
    }

    /**
     * @return void
     */
    public function testSetNobodyPooledFails(): void
    {
        $this->expectException(UnknownIconSetException::class);

        $this->renderer()->render('no-such-set', 'tag');
    }

    /**
     * A renderer over one stroke-drawn set holding `tag`, also known as `local_offer`
     *
     * @return SvgIconRenderer
     */
    private function renderer(): SvgIconRenderer
    {
        $files = new GlyphFiles([
            'Test_Module::outline.json' => [
                'glyphs' => ['tag' => ['M3 9h18', 'M2 12a10 10 0 1 0 20 0Z']],
                'aliases' => ['local_offer' => 'tag'],
            ],
        ]);
        $set = new IconSet(
            $files,
            'outline',
            '0 0 24 24',
            ['width' => '24', 'height' => '24', 'fill' => 'none', 'stroke' => 'currentColor'],
            ['Test_Module::outline.json']
        );

        return new SvgIconRenderer(new IconSetPool(['outline' => $set]), new EscaperFake());
    }
}
