<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\GlyphNamesProviderInterface;
use Hryvinskyi\Icons\Api\IconSetPoolInterface;
use Hryvinskyi\Icons\Api\PageGlyphsInterface;
use Psr\Log\LoggerInterface;

/**
 * The declared and provided glyphs of an area, read once per request
 *
 * Sets are listed by code and glyphs by name, both in alphabetical order, so the same declarations always print the
 * same text.
 */
class PageGlyphs implements PageGlyphsInterface
{
    /**
     * The glyphs, once read
     *
     * @var array<string, array{viewBox: string, glyphs: array<string, non-empty-list<string>>}>|null
     */
    private ?array $glyphs = null;

    /**
     * @param IconSetPoolInterface $sets
     * @param LoggerInterface $logger Told of every name a set does not hold
     * @param array<string,array<array-key,string>> $names Set code → the names declared for it
     * @param array<array-key,object> $providers Each a GlyphNamesProviderInterface; anything else fails when read
     */
    public function __construct(
        private readonly IconSetPoolInterface $sets,
        private readonly LoggerInterface $logger,
        private readonly array $names = [],
        private readonly array $providers = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getGlyphs(): array
    {
        if ($this->glyphs !== null) {
            return $this->glyphs;
        }
        $glyphs = [];
        foreach ($this->namesBySet() as $code => $names) {
            $set = $this->sets->get($code);
            $drawn = [];
            foreach ($names as $name) {
                if (!$set->hasGlyph($name)) {
                    $this->logger->warning(
                        'A page declares a glyph its icon set does not hold; the page draws its fallback.',
                        ['set' => $code, 'glyph' => $name]
                    );
                    continue;
                }
                $drawn[$name] = $set->getPaths($name);
            }
            if ($drawn !== []) {
                $glyphs[$code] = ['viewBox' => $set->getViewBox(), 'glyphs' => $drawn];
            }
        }

        return $this->glyphs = $glyphs;
    }

    /**
     * Every declared and provided name once, by set code, both sorted
     *
     * @return array<string, list<string>>
     * @throws \LogicException When a provider is not a GlyphNamesProviderInterface
     */
    private function namesBySet(): array
    {
        $byCode = [];
        foreach ($this->names as $code => $names) {
            foreach ($names as $name) {
                $byCode[(string) $code][$name] = true;
            }
        }
        foreach ($this->providers as $key => $provider) {
            if (!$provider instanceof GlyphNamesProviderInterface) {
                throw new \LogicException(sprintf(
                    'The glyph names provider "%s" is a %s, not a %s.',
                    $key,
                    get_debug_type($provider),
                    GlyphNamesProviderInterface::class
                ));
            }
            foreach ($provider->getNames() as $code => $names) {
                foreach ($names as $name) {
                    $byCode[$code][$name] = true;
                }
            }
        }
        $sorted = [];
        foreach ($byCode as $code => $names) {
            $list = array_map('strval', array_keys($names));
            sort($list);
            $sorted[$code] = $list;
        }
        ksort($sorted);

        return $sorted;
    }
}
