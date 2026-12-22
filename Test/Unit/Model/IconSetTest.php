<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Model;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Api\Exception\UnknownGlyphException;
use Hryvinskyi\Icons\Model\IconSet;
use Hryvinskyi\Icons\Test\Unit\Fake\GlyphFiles;
use PHPUnit\Framework\TestCase;

/**
 * A set holds the glyphs and aliases of all its files, each file read once, and of a file split by the names' first
 * character only the part a name is in; a name drawn in two ways, or an alias that hides a glyph or stands for none,
 * fails when that name is asked for
 *
 * @phpstan-type GlyphFile array{glyphs: array<string, non-empty-list<string>>, aliases: array<string, string>}
 */
class IconSetTest extends TestCase
{
    /**
     * Glyphs of every file are drawn, an alias draws its glyph, and the files are read once
     *
     * @return void
     */
    public function testGlyphsOfAllFilesAndTheirAliases(): void
    {
        $files = new GlyphFiles([
            'A_Module::one.json' => ['glyphs' => ['sell' => ['M1 1']], 'aliases' => ['local_offer' => 'sell']],
            'B_Module::two.json' => ['glyphs' => ['add' => ['M2 2', 'M3 3']], 'aliases' => ['plus' => 'add']],
        ]);
        $set = $this->set($files, ['icons' => 'A_Module::one.json', 'extra' => 'B_Module::two.json']);

        self::assertSame(['M1 1'], $set->getPaths('local_offer'));
        self::assertSame(['M2 2', 'M3 3'], $set->getPaths('add'));
        self::assertSame(['M2 2', 'M3 3'], $set->getPaths('plus'), 'an alias in one file may stand for a glyph of it');
        self::assertTrue($set->hasGlyph('sell'));
        self::assertFalse($set->hasGlyph('toString'));
        self::assertSame(['A_Module::one.json', 'B_Module::two.json'], $files->reads);
    }

    /**
     * An alias may stand for a glyph another file of the set holds
     *
     * @return void
     */
    public function testAliasAcrossFiles(): void
    {
        $set = $this->set(new GlyphFiles([
            'A_Module::one.json' => ['glyphs' => ['sell' => ['M1 1']], 'aliases' => []],
            'B_Module::two.json' => ['glyphs' => [], 'aliases' => ['local_offer' => 'sell']],
        ]), ['A_Module::one.json', 'B_Module::two.json']);

        self::assertSame(['M1 1'], $set->getPaths('local_offer'));
    }

    /**
     * Of a file split by first character, only the part the asked name is in is read, and for an alias the part its
     * glyph is in
     *
     * @return void
     */
    public function testOnlyThePartOfTheAskedNameIsRead(): void
    {
        $files = new GlyphFiles([
            'A_Module::set/a.json' => ['glyphs' => ['add' => ['M2 2']], 'aliases' => []],
            'A_Module::set/l.json' => ['glyphs' => ['lock' => ['M3 3']], 'aliases' => ['local_offer' => 'sell']],
            'A_Module::set/s.json' => ['glyphs' => ['sell' => ['M1 1']], 'aliases' => []],
        ]);
        $set = $this->set($files, ['A_Module::set/{initial}.json']);

        self::assertSame(['M3 3'], $set->getPaths('lock'));
        self::assertSame(['A_Module::set/l.json'], $files->reads);
        self::assertSame(['M1 1'], $set->getPaths('local_offer'));
        self::assertSame(['A_Module::set/l.json', 'A_Module::set/s.json'], $files->reads);
    }

    /**
     * Text that is no glyph name is a glyph the set does not hold, not a fault of its data
     *
     * @return void
     */
    public function testTextThatIsNoGlyphNameIsNotHeld(): void
    {
        $files = new GlyphFiles(['A_Module::set/s.json' => ['glyphs' => ['sell' => ['M1 1']], 'aliases' => []]]);
        $set = $this->set($files, ['A_Module::set/{initial}.json']);

        self::assertTrue($set->hasGlyph('sell'));
        self::assertFalse($set->hasGlyph(''));
    }

    /**
     * Two files that draw a name the same way agree, so a module's own copy of a glyph the set gained is no fault
     *
     * @return void
     */
    public function testTheSameDrawingInTwoFilesIsNoConflict(): void
    {
        $set = $this->set(new GlyphFiles([
            'A_Module::one.json' => ['glyphs' => ['sell' => ['M1 1', 'M2 2']], 'aliases' => []],
            'B_Module::two.json' => ['glyphs' => ['sell' => ['M1 1', 'M2 2']], 'aliases' => []],
        ]), ['A_Module::one.json', 'B_Module::two.json']);

        self::assertSame(['M1 1', 'M2 2'], $set->getPaths('sell'));
    }

    /**
     * A name the set does not hold has no paths
     *
     * @return void
     */
    public function testUnknownGlyphFails(): void
    {
        $files = new GlyphFiles(['A_Module::one.json' => ['glyphs' => ['sell' => ['M1 1']], 'aliases' => []]]);
        $set = $this->set($files, ['A_Module::one.json']);

        $this->expectException(UnknownGlyphException::class);
        $this->expectExceptionMessage('"add"');

        $set->getPaths('add');
    }

    /**
     * Two files drawing one name in two ways, an alias hiding a glyph, an alias for no glyph and two files giving one
     * alias two glyphs each fail, naming the name
     *
     * @return array<string, array{0: array<string, GlyphFile>, 1: string}>
     */
    public static function conflicts(): array
    {
        return [
            'a glyph drawn in two ways' => [[
                'A_Module::one.json' => ['glyphs' => ['sell' => ['M1 1']], 'aliases' => []],
                'B_Module::two.json' => ['glyphs' => ['sell' => ['M2 2']], 'aliases' => []],
            ], 'sell'],
            'an alias hiding a glyph' => [[
                'A_Module::one.json' => [
                    'glyphs' => ['sell' => ['M1 1'], 'add' => ['M2 2']],
                    'aliases' => ['add' => 'sell'],
                ],
            ], 'add'],
            'an alias for no glyph' => [[
                'A_Module::one.json' => ['glyphs' => ['sell' => ['M1 1']], 'aliases' => ['local_offer' => 'tag']],
            ], 'local_offer'],
            'an alias given two glyphs' => [[
                'A_Module::one.json' => [
                    'glyphs' => ['sell' => ['M1 1'], 'tag' => ['M2 2']],
                    'aliases' => ['label' => 'sell'],
                ],
                'B_Module::two.json' => ['glyphs' => [], 'aliases' => ['label' => 'tag']],
            ], 'label'],
        ];
    }

    /**
     * @param array<string, GlyphFile> $files
     * @param string $named
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('conflicts')]
    public function testConflictFailsWhenItsNameIsAskedFor(array $files, string $named): void
    {
        $set = $this->set(new GlyphFiles($files), array_keys($files));

        $this->expectException(InvalidGlyphDataException::class);
        $this->expectExceptionMessage('"' . $named . '"');

        $set->hasGlyph($named);
    }

    /**
     * A set of the test's files
     *
     * @param GlyphFiles $files
     * @param array<array-key, string> $fileIds
     * @return IconSet
     */
    private function set(GlyphFiles $files, array $fileIds): IconSet
    {
        return new IconSet($files, 'test-set', '0 0 24 24', ['fill' => 'currentColor'], $fileIds);
    }
}
