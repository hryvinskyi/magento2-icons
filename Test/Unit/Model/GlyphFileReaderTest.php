<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Model;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Model\GlyphFileReader;
use Hryvinskyi\Icons\Model\ModuleJsonReader;
use Hryvinskyi\Icons\Test\Unit\Fake\ModuleDirectories;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A glyph data file is found by its file id inside its module, and read only when it holds named glyphs of path data
 * and aliases; anything else fails naming the file
 */
class GlyphFileReaderTest extends TestCase
{
    /**
     * The test module's directory
     *
     * @var string
     */
    private string $module;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->module = sys_get_temp_dir() . '/icons-reader-' . bin2hex(random_bytes(4));
        mkdir($this->module . '/data', 0777, true);
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        foreach (glob($this->module . '/data/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->module . '/data');
        rmdir($this->module);
    }

    /**
     * A file the generator writes is read into its glyphs and aliases; what it says of its source is not kept
     *
     * @return void
     */
    public function testReadsGlyphsAndAliases(): void
    {
        $this->write('set.json', '{"source": {"package": "p", "version": "1.0.0", "licence": "MIT"},'
            . ' "glyphs": {"sell": ["M1-1h2Z", "M2 2l1 1"], "add": ["M3 3v4"]}, "aliases": {"local_offer": "sell"}}');

        self::assertSame(
            [
                'glyphs' => ['sell' => ['M1-1h2Z', 'M2 2l1 1'], 'add' => ['M3 3v4']],
                'aliases' => ['local_offer' => 'sell'],
            ],
            $this->reader()->read('Test_Module::data/set.json')
        );
    }

    /**
     * A file without aliases has none
     *
     * @return void
     */
    public function testAliasesMayBeLeftOut(): void
    {
        $this->write('set.json', '{"glyphs": {"add": ["M3 3v4"]}}');

        self::assertSame(
            ['glyphs' => ['add' => ['M3 3v4']], 'aliases' => []],
            $this->reader()->read('Test_Module::data/set.json')
        );
    }

    /**
     * A name written in digits only is a glyph name like any other
     *
     * @return void
     */
    public function testNameOfDigitsOnlyIsRead(): void
    {
        $this->write('set.json', '{"glyphs": {"123": ["M3 3v4"]}, "aliases": {"360": "123"}}');

        $read = $this->reader()->read('Test_Module::data/set.json');

        self::assertSame(['M3 3v4'], $read['glyphs']['123'] ?? null);
        self::assertSame('123', $read['aliases']['360'] ?? null);
    }

    /**
     * Every way a file can fail to be glyph data
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function faults(): array
    {
        return [
            'not JSON' => ['{"glyphs": ', 'Test_Module::data/set.json'],
            'no glyphs' => ['{"aliases": {}}', 'Test_Module::data/set.json'],
            'glyphs not an object' => ['{"glyphs": ["M1 1"]}', 'Test_Module::data/set.json'],
            'a glyph not a list' => ['{"glyphs": {"add": "M1 1"}}', 'Test_Module::data/set.json'],
            'a glyph drawing nothing' => ['{"glyphs": {"add": []}}', 'Test_Module::data/set.json'],
            'a path outside the alphabet' => [
                '{"glyphs": {"add": ["M1 1\"/><script>"]}}',
                'Test_Module::data/set.json',
            ],
            'a name of another form' => ['{"glyphs": {"Add Me": ["M1 1"]}}', 'Test_Module::data/set.json'],
            'an alias not a name' => [
                '{"glyphs": {"add": ["M1 1"]}, "aliases": {"plus": 3}}',
                'Test_Module::data/set.json',
            ],
            'a missing file' => ['{"glyphs": {}}', 'Test_Module::data/absent.json'],
            'an unknown module' => ['{"glyphs": {}}', 'Other_Module::data/set.json'],
            'a path leaving the module' => ['{"glyphs": {}}', 'Test_Module::../set.json'],
            'no module in the file id' => ['{"glyphs": {}}', 'data/set.json'],
        ];
    }

    /**
     * Each fault fails, naming the file id
     *
     * @param string $content
     * @param string $fileId
     * @return void
     */
    #[DataProvider('faults')]
    public function testFaultFailsNamingTheFile(string $content, string $fileId): void
    {
        $this->write('set.json', $content);

        $this->expectException(InvalidGlyphDataException::class);
        $this->expectExceptionMessage($fileId);

        $this->reader()->read($fileId);
    }

    /**
     * Write a file into the test module's data directory
     *
     * @param string $name
     * @param string $content
     * @return void
     */
    private function write(string $name, string $content): void
    {
        file_put_contents($this->module . '/data/' . $name, $content);
    }

    /**
     * The reader over the test module
     *
     * @return GlyphFileReader
     */
    private function reader(): GlyphFileReader
    {
        return new GlyphFileReader(
            new ModuleJsonReader(new ModuleDirectories(['Test_Module' => $this->module]), new File(), new Json())
        );
    }
}
