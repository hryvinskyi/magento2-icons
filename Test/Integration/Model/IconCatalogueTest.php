<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Integration\Model;

use Hryvinskyi\Icons\Api\IconCatalogueInterface;
use Hryvinskyi\Icons\Api\IconSetPoolInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The catalogue the container wires offers the package's own sets, and every icon it offers can be drawn
 */
class IconCatalogueTest extends TestCase
{
    /**
     * The package's sets are offered in order, under names a person reads
     *
     * @return void
     */
    public function testThePackagesSetsAreOffered(): void
    {
        self::assertSame([
            'material-symbols-outlined' => 'Material Symbols',
            'material-symbols-filled' => 'Material Symbols, filled',
            'lucide' => 'Lucide',
        ], $this->catalogue()->sets());
    }

    /**
     * A name found in a set is a glyph that set draws, for every name of every offered set
     *
     * @return void
     */
    public function testEveryOfferedIconIsDrawnByItsSet(): void
    {
        $sets = Bootstrap::getObjectManager()->get(IconSetPoolInterface::class);
        self::assertInstanceOf(IconSetPoolInterface::class, $sets);

        foreach (array_keys($this->catalogue()->sets()) as $code) {
            $all = $this->catalogue()->search($code, '', 0, PHP_INT_MAX);
            self::assertGreaterThan(1000, $all->getTotal(), $code);
            $set = $sets->get($code);
            $notDrawn = array_filter($all->getNames(), static fn (string $name): bool => !$set->hasGlyph($name));
            self::assertSame([], $notDrawn, $code);
        }
    }

    /**
     * An icon of the package is found by a tag it came with and by its alias
     *
     * @return void
     */
    public function testAnIconIsFoundByItsTagsAndAliases(): void
    {
        $catalogue = $this->catalogue();
        $aliased = $catalogue->search('material-symbols-outlined', 'local_offer', 0, 100);

        self::assertContains('tag', $catalogue->search('lucide', 'ticket', 0, 100)->getNames());
        self::assertContains('sell', $aliased->getNames());
    }

    /**
     * The catalogue as the container wires it
     *
     * @return IconCatalogueInterface
     */
    private function catalogue(): IconCatalogueInterface
    {
        $catalogue = Bootstrap::getObjectManager()->get(IconCatalogueInterface::class);
        self::assertInstanceOf(IconCatalogueInterface::class, $catalogue);

        return $catalogue;
    }
}
