<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Model;

use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;
use Hryvinskyi\Icons\Model\IconCatalogue;
use Hryvinskyi\Icons\Test\Unit\Fake\IconSearchResultFactoryFake;
use Hryvinskyi\Icons\Test\Unit\Fake\OfferedIcons;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Icons of an offered set are found by words: every word in the name or the tags, the names that start with the words
 * first, then those that hold them, then those found by their tags, each group by name, one page at a time
 */
class IconCatalogueTest extends TestCase
{
    /**
     * What a person types, and the icons it finds, in order
     *
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function searches(): array
    {
        return [
            'names starting with the words, then holding them, then tagged, whatever the case' => [
                ' Arrow  BACK ',
                ['arrow_back', 'arrow_back_ios', 'turn-back-arrow', 'undo'],
            ],
            'a word not finished yet, written as names are' => [
                'arrow_b',
                ['arrow_back', 'arrow_back_ios', 'turn-back-arrow', 'undo'],
            ],
            'one word in the name and the other in a tag' => ['undo arrow', ['undo']],
            'a word that is found nowhere' => ['arrow sideways', []],
            'a sign that is a tag' => ['+', ['add']],
            'no words' => [
                '  ',
                ['10k', '123', 'add', 'arrow_back', 'arrow_back_ios', 'turn-back-arrow', 'undo'],
            ],
        ];
    }

    /**
     * @param string $words
     * @param list<string> $found
     * @return void
     */
    #[DataProvider('searches')]
    public function testFindsByWordsInOrder(string $words, array $found): void
    {
        $result = $this->catalogue()->search('outlined', $words, 0, 100);

        self::assertSame($found, $result->getNames());
        self::assertSame(count($found), $result->getTotal());
    }

    /**
     * A page holds the names from the offset on, and says how many there are in all
     *
     * @return void
     */
    public function testPageOfTheFoundIcons(): void
    {
        $result = $this->catalogue()->search('outlined', 'arrow', 1, 2);

        self::assertSame(['arrow_back_ios', 'turn-back-arrow'], $result->getNames());
        self::assertSame(4, $result->getTotal());
    }

    /**
     * A place before the first icon is the first one, and room for fewer than none is none
     *
     * @return void
     */
    public function testNegativePlaceAndRoomNeverCountFromTheEnd(): void
    {
        self::assertSame(['arrow_back'], $this->catalogue()->search('outlined', 'arrow', -1, 1)->getNames());
        self::assertSame([], $this->catalogue()->search('outlined', 'arrow', 0, -1)->getNames());
    }

    /**
     * @return void
     */
    public function testSetNobodyOffersFails(): void
    {
        $this->expectException(UnknownIconSetException::class);
        $this->expectExceptionMessage('"filled"');

        $this->catalogue()->search('filled', '', 0, 1);
    }

    /**
     * @return void
     */
    public function testItemThatIsNoOfferedSetFails(): void
    {
        $catalogue = new IconCatalogue(new IconSearchResultFactoryFake(), ['broken' => new \stdClass()]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"broken"');

        $catalogue->sets();
    }

    /**
     * A catalogue that offers one set, `outlined`
     *
     * @return IconCatalogue
     */
    private function catalogue(): IconCatalogue
    {
        return new IconCatalogue(new IconSearchResultFactoryFake(), ['outlined' => new OfferedIcons([
            'undo' => ['go back', 'Arrow'],
            'turn-back-arrow' => [],
            '123' => [],
            'arrow_back_ios' => [],
            '10k' => ['video'],
            'arrow_back' => ['arrow'],
            'add' => ['+', 'plus'],
        ])]);
    }
}
