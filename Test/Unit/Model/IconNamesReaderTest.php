<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Model;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Model\IconNamesReader;
use Hryvinskyi\Icons\Test\Unit\Fake\ModuleJson;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An icon names file gives each icon's name with its tags; anything else fails naming the file
 */
class IconNamesReaderTest extends TestCase
{
    /**
     * @return void
     */
    public function testReadsNamesWithTheirTags(): void
    {
        $read = $this->reader(['source' => 'p', 'names' => ['sell' => ['price tag', '€'], 123 => []]])
            ->read('Test_Module::data/names.json');

        self::assertSame(['sell' => ['price tag', '€'], 123 => []], $read);
    }

    /**
     * Every way a file can fail to be icon names
     *
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function faults(): array
    {
        return [
            'no names' => [['glyphs' => []]],
            'names not an object' => [['names' => ['sell', 'add']]],
            'a name of another form' => [['names' => ['Add Me' => []]]],
            'tags not a list' => [['names' => ['add' => 'plus']]],
            'a tag not text' => [['names' => ['add' => [['plus']]]]],
        ];
    }

    /**
     * @param array<string, mixed> $content
     * @return void
     */
    #[DataProvider('faults')]
    public function testFaultFailsNamingTheFile(array $content): void
    {
        $this->expectException(InvalidGlyphDataException::class);
        $this->expectExceptionMessage('Test_Module::data/names.json');

        $this->reader($content)->read('Test_Module::data/names.json');
    }

    /**
     * The reader over one file of this content
     *
     * @param array<string, mixed> $content
     * @return IconNamesReader
     */
    private function reader(array $content): IconNamesReader
    {
        return new IconNamesReader(new ModuleJson(['Test_Module::data/names.json' => $content]));
    }
}
