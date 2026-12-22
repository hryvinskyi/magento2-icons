<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\Data\IconSearchResultInterface;
use Hryvinskyi\Icons\Api\Data\IconSearchResultInterfaceFactory;
use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;
use Hryvinskyi\Icons\Api\IconCatalogueInterface;
use Hryvinskyi\Icons\Api\OfferedIconSetInterface;

/**
 * The sets of the `sets` argument, in its order, searched by the names and tags each of them gives
 *
 * A word may be a part of a name or tag, so an icon is found while its name is still being typed. Letter case does not
 * matter, and the words may be typed as names are written: `arrow_back` searches for "arrow back".
 */
class IconCatalogue implements IconCatalogueInterface
{
    /**
     * How near the words are to an icon, nearest first: its name starts with them, holds them, or its tags are needed
     */
    private const NAME_STARTS = 0;
    private const NAME_HOLDS = 1;
    private const TAGS_HOLD = 2;

    /**
     * @param IconSearchResultInterfaceFactory $results
     * @param array<string,object> $sets Set code → an OfferedIconSetInterface; anything else fails when it is asked for
     */
    public function __construct(
        private readonly IconSearchResultInterfaceFactory $results,
        private readonly array $sets = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function sets(): array
    {
        $labels = [];
        foreach (array_keys($this->sets) as $code) {
            $labels[$code] = $this->offered($code)->getLabel();
        }

        return $labels;
    }

    /**
     * @inheritDoc
     */
    public function search(string $set, string $words, int $offset, int $limit): IconSearchResultInterface
    {
        $asked = preg_split('/[\s_-]+/', mb_strtolower($words), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $found = [self::NAME_STARTS => [], self::NAME_HOLDS => [], self::TAGS_HOLD => []];
        foreach ($this->offered($set)->getIcons() as $name => $tags) {
            $nearness = $this->nearness($asked, (string) $name, $tags);
            if ($nearness !== null) {
                $found[$nearness][] = (string) $name;
            }
        }
        $names = [];
        foreach ($found as $group) {
            sort($group, SORT_STRING);
            array_push($names, ...$group);
        }

        return $this->results->create([
            'names' => array_slice($names, max(0, $offset), max(0, $limit)),
            'total' => count($names),
        ]);
    }

    /**
     * How near the words are to an icon
     *
     * @param list<string> $words Lower-case words
     * @param string $name
     * @param list<string> $tags
     * @return self::NAME_STARTS|self::NAME_HOLDS|self::TAGS_HOLD|null Null when a word is found nowhere
     */
    private function nearness(array $words, string $name, array $tags): ?int
    {
        $spoken = strtr($name, '_-', '  ');
        if (str_starts_with($spoken, implode(' ', $words))) {
            return self::NAME_STARTS;
        }
        $elsewhere = array_filter($words, static fn (string $word): bool => !str_contains($spoken, $word));
        if ($elsewhere === []) {
            return self::NAME_HOLDS;
        }
        $tagged = mb_strtolower(implode("\n", $tags));
        foreach ($elsewhere as $word) {
            if (!str_contains($tagged, $word)) {
                return null;
            }
        }

        return self::TAGS_HOLD;
    }

    /**
     * The offered set of a code
     *
     * @param string $code
     * @return OfferedIconSetInterface
     * @throws UnknownIconSetException When the set is not offered
     */
    private function offered(string $code): OfferedIconSetInterface
    {
        $set = $this->sets[$code] ?? throw new UnknownIconSetException(
            sprintf('No icon set with the code "%s" is offered.', $code)
        );
        if (!$set instanceof OfferedIconSetInterface) {
            throw new \LogicException(sprintf(
                'The icon set offered as "%s" is a %s, not an %s.',
                $code,
                get_debug_type($set),
                OfferedIconSetInterface::class
            ));
        }

        return $set;
    }
}
