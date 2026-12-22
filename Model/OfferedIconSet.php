<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\OfferedIconSetInterface;

/**
 * An offered set whose icons come from files of names, configured in `di.xml`
 *
 * Each offered set is a virtual type of this class with its label, a phrase translated when it is asked for, and
 * `files`, an array of file ids. A module that adds glyphs to a set makes them findable with an item of its own in
 * `files`. An icon two files name has the tags of both. The files are read once, the first time the icons are asked
 * for.
 */
class OfferedIconSet implements OfferedIconSetInterface
{
    /**
     * The icons with their tags, once read
     *
     * @var array<array-key, list<string>>|null
     */
    private ?array $icons = null;

    /**
     * @param IconNamesReaderInterface $reader
     * @param string $label
     * @param array<array-key,string> $files File ids of the set's files of icon names
     */
    public function __construct(
        private readonly IconNamesReaderInterface $reader,
        private readonly string $label,
        private readonly array $files = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __($this->label);
    }

    /**
     * @inheritDoc
     */
    public function getIcons(): array
    {
        if ($this->icons !== null) {
            return $this->icons;
        }
        $icons = [];
        foreach ($this->files as $fileId) {
            foreach ($this->reader->read($fileId) as $name => $tags) {
                $icons[$name] = isset($icons[$name])
                    ? array_values(array_unique([...$icons[$name], ...$tags]))
                    : $tags;
            }
        }

        return $this->icons = $icons;
    }
}
