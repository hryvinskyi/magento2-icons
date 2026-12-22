<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Api\IconSetInterface;

/**
 * Reads a file of icon names and refuses a name that has not the form of a glyph name and a tag that is not text
 */
class IconNamesReader implements IconNamesReaderInterface
{
    /**
     * @param ModuleJsonReaderInterface $files
     */
    public function __construct(private readonly ModuleJsonReaderInterface $files)
    {
    }

    /**
     * @inheritDoc
     */
    public function read(string $fileId): array
    {
        $names = $this->files->read($fileId)['names'] ?? null;
        if (!is_array($names) || ($names !== [] && array_is_list($names))) {
            $this->fail($fileId, 'holds no names object');
        }
        $read = [];
        foreach ($names as $name => $tags) {
            if (preg_match(IconSetInterface::NAME_PATTERN, (string) $name) !== 1) {
                $this->fail($fileId, sprintf('holds "%s", which is not a glyph name', $name));
            }
            $read[$name] = $this->tags($fileId, (string) $name, $tags);
        }

        return $read;
    }

    /**
     * The tags of an icon
     *
     * @param string $fileId
     * @param string $name
     * @param mixed $tags The decoded tags, checked here
     * @return list<string>
     * @throws InvalidGlyphDataException
     */
    private function tags(string $fileId, string $name, mixed $tags): array
    {
        if (!is_array($tags)) {
            $this->fail($fileId, sprintf('gives the icon "%s" no list of tags', $name));
        }
        $read = [];
        foreach ($tags as $tag) {
            if (!is_string($tag)) {
                $this->fail($fileId, sprintf('gives the icon "%s" a tag that is not text', $name));
            }
            $read[] = $tag;
        }

        return $read;
    }

    /**
     * Refuse a file
     *
     * @param string $fileId
     * @param string $problem Completes "The icon data file … "
     * @return never
     * @throws InvalidGlyphDataException Always
     */
    private function fail(string $fileId, string $problem): never
    {
        throw new InvalidGlyphDataException(sprintf('The icon data file %s %s.', $fileId, $problem));
    }
}
