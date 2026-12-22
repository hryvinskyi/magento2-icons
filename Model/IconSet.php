<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Api\Exception\UnknownGlyphException;
use Hryvinskyi\Icons\Api\IconSetInterface;

/**
 * A set whose glyphs and aliases come from glyph data files, configured in `di.xml`
 *
 * Each set is a virtual type of this class with its code, view box, presentation attributes and `files`, an array of
 * file ids. A module adds glyphs to a set with an item of its own in `files`.
 *
 * A file id may hold `{initial}`: it then names a file for each first character a name can have (`a` to `z`, `0` to
 * `9`), each holding the glyphs and aliases whose names start with it, and all of them exist. Of these only the file
 * the asked name is in is read, and for an alias the file its glyph is in, so a page that draws a few glyphs of a
 * large set never reads the rest. Every file is read once.
 *
 * A name two files draw differently, an alias that hides a glyph, an alias two files give different glyphs and an
 * alias standing for no glyph of the set fail when that name is asked for: none of them can be settled without
 * choosing one module's drawing over another's.
 */
class IconSet implements IconSetInterface
{
    /**
     * Stands for the first character of the asked name in a file id
     */
    private const INITIAL = '{initial}';

    /**
     * The files read so far, by file id
     *
     * @var array<string, array{glyphs: array<array-key, non-empty-list<string>>, aliases: array<array-key, string>}>
     */
    private array $read = [];

    /**
     * @param GlyphFileReaderInterface $reader
     * @param string $code
     * @param string $viewBox
     * @param array<string,string> $attributes SVG presentation attribute name → value
     * @param array<array-key,string> $files File ids of the set's glyph data files, `{initial}` allowed in each
     */
    public function __construct(
        private readonly GlyphFileReaderInterface $reader,
        private readonly string $code,
        private readonly string $viewBox,
        private readonly array $attributes = [],
        private readonly array $files = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getViewBox(): string
    {
        return $this->viewBox;
    }

    /**
     * @inheritDoc
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * @inheritDoc
     */
    public function hasGlyph(string $name): bool
    {
        return $this->paths($name) !== null;
    }

    /**
     * @inheritDoc
     */
    public function getPaths(string $name): array
    {
        return $this->paths($name) ?? throw new UnknownGlyphException(
            sprintf('The icon set "%s" holds no glyph "%s".', $this->code, $name)
        );
    }

    /**
     * The path data of the glyph a name or alias stands for
     *
     * @param string $name
     * @return non-empty-list<string>|null Null when the set holds neither
     * @throws InvalidGlyphDataException
     */
    private function paths(string $name): ?array
    {
        $drawn = $this->drawn($name);
        $glyph = $this->aliased($name);
        if ($glyph === null) {
            return $drawn;
        }
        if ($drawn !== null) {
            $this->conflict(sprintf('has an alias "%s" that hides a glyph of that name', $name));
        }

        return $this->drawn($glyph)
            ?? $this->conflict(sprintf('has an alias "%s" for "%s", a glyph it does not hold', $name, $glyph));
    }

    /**
     * The path data the files draw under a glyph's own name
     *
     * @param string $name
     * @return non-empty-list<string>|null
     * @throws InvalidGlyphDataException
     */
    private function drawn(string $name): ?array
    {
        $drawn = null;
        foreach ($this->filesOf($name) as $file) {
            $paths = $file['glyphs'][$name] ?? $drawn;
            if ($drawn !== null && $paths !== $drawn) {
                $this->conflict(sprintf('draws the glyph "%s" in two ways', $name));
            }
            $drawn = $paths;
        }

        return $drawn;
    }

    /**
     * The glyph the files make a name an alias of
     *
     * @param string $name
     * @return string|null
     * @throws InvalidGlyphDataException
     */
    private function aliased(string $name): ?string
    {
        $aliased = null;
        foreach ($this->filesOf($name) as $file) {
            $glyph = $file['aliases'][$name] ?? $aliased;
            if ($aliased !== null && $glyph !== $aliased) {
                $this->conflict(sprintf('gives the alias "%s" two glyphs', $name));
            }
            $aliased = $glyph;
        }

        return $aliased;
    }

    /**
     * The files a name can be in; none when the text has not the form of a name
     *
     * @param string $name
     * @return list<array{glyphs: array<array-key, non-empty-list<string>>, aliases: array<array-key, string>}>
     * @throws InvalidGlyphDataException
     */
    private function filesOf(string $name): array
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            return [];
        }
        $files = [];
        foreach ($this->files as $fileId) {
            $fileId = str_replace(self::INITIAL, $name[0], $fileId);
            $files[] = $this->read[$fileId] ??= $this->reader->read($fileId);
        }

        return $files;
    }

    /**
     * Refuse the set's data
     *
     * @param string $problem Completes "The icon set … "
     * @return never
     * @throws InvalidGlyphDataException Always
     */
    private function conflict(string $problem): never
    {
        throw new InvalidGlyphDataException(sprintf('The icon set "%s" %s.', $this->code, $problem));
    }
}
