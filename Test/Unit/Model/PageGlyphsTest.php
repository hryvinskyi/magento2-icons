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
use Hryvinskyi\Icons\Model\PageGlyphs;
use Hryvinskyi\Icons\Test\Unit\Fake\FixedNames;
use Hryvinskyi\Icons\Test\Unit\Fake\GlyphFiles;
use Hryvinskyi\Icons\Test\Unit\Fake\RecordingLogger;
use PHPUnit\Framework\TestCase;

/**
 * The glyphs a page prints are those of the declared and the provided names, by set and by name, each under the name
 * asked for; a name its set lacks is left out and logged, a set nobody pooled fails, and a set none of whose names it
 * holds is left out
 */
class PageGlyphsTest extends TestCase
{
    /**
     * The test's logger
     *
     * @var RecordingLogger
     */
    private RecordingLogger $logger;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->logger = new RecordingLogger();
    }

    /**
     * @return void
     */
    public function testDeclaredAndProvidedGlyphsBySetAndName(): void
    {
        $page = $this->page(
            ['outlined' => ['tune' => 'tune', 'sell' => 'sell'], 'filled' => ['error' => 'error']],
            [new FixedNames(['outlined' => ['local_offer', 'tune']])]
        );

        self::assertSame(
            [
                'filled' => ['viewBox' => '0 -960 960 960', 'glyphs' => ['error' => ['M9 9']]],
                'outlined' => [
                    'viewBox' => '0 -960 960 960',
                    'glyphs' => ['local_offer' => ['M1 1'], 'sell' => ['M1 1'], 'tune' => ['M2 2', 'M3 3']],
                ],
            ],
            $page->getGlyphs()
        );
        self::assertSame([], $this->logger->records);
    }

    /**
     * @return void
     */
    public function testNameTheSetLacksIsLeftOutAndLogged(): void
    {
        $page = $this->page(['outlined' => ['tune' => 'tune', 'gone' => 'gone'], 'filled' => ['absent' => 'absent']]);

        self::assertSame(
            ['outlined' => ['viewBox' => '0 -960 960 960', 'glyphs' => ['tune' => ['M2 2', 'M3 3']]]],
            $page->getGlyphs()
        );
        $logged = array_map(
            static fn (array $record): string => sprintf(
                '%s/%s',
                is_string($record['context']['set'] ?? null) ? $record['context']['set'] : '',
                is_string($record['context']['glyph'] ?? null) ? $record['context']['glyph'] : ''
            ),
            $this->logger->records
        );
        sort($logged);
        self::assertSame(['filled/absent', 'outlined/gone'], $logged);
    }

    /**
     * @return void
     */
    public function testUnknownSetFails(): void
    {
        $this->expectException(UnknownIconSetException::class);
        $this->expectExceptionMessage('"lost"');

        $this->page([], [new FixedNames(['lost' => ['tune']])])->getGlyphs();
    }

    /**
     * @return void
     */
    public function testProviderThatIsNoProviderFails(): void
    {
        $this->expectException(\LogicException::class);

        $this->page([], ['broken' => new \stdClass()])->getGlyphs();
    }

    /**
     * Page glyphs over two sets: `outlined` holds `sell` (alias `local_offer`) and `tune`, `filled` holds `error`
     *
     * @param array<string, array<string, string>> $names
     * @param array<array-key, object> $providers
     * @return PageGlyphs
     */
    private function page(array $names, array $providers = []): PageGlyphs
    {
        $files = new GlyphFiles([
            'Test_Module::outlined.json' => [
                'glyphs' => ['sell' => ['M1 1'], 'tune' => ['M2 2', 'M3 3']],
                'aliases' => ['local_offer' => 'sell'],
            ],
            'Test_Module::filled.json' => ['glyphs' => ['error' => ['M9 9']], 'aliases' => []],
        ]);
        $pool = new IconSetPool([
            'outlined' => new IconSet($files, 'outlined', '0 -960 960 960', [], ['Test_Module::outlined.json']),
            'filled' => new IconSet($files, 'filled', '0 -960 960 960', [], ['Test_Module::filled.json']),
        ]);

        return new PageGlyphs($pool, $this->logger, $names, $providers);
    }
}
