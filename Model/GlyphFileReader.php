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
 * Reads a glyph data file and refuses anything that is not glyph data
 *
 * Every name must have the form of a glyph name and every path must stay inside the path alphabet, so nothing a file
 * holds can leave the attribute it is printed in.
 */
class GlyphFileReader implements GlyphFileReaderInterface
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
        $data = $this->files->read($fileId);

        return [
            'glyphs' => $this->glyphs($fileId, $data['glyphs'] ?? null),
            'aliases' => $this->aliases($fileId, $data['aliases'] ?? []),
        ];
    }

    /**
     * The glyphs of the file
     *
     * @param string $fileId
     * @param mixed $glyphs The decoded `glyphs` member, checked here
     * @return array<string, non-empty-list<string>>
     * @throws InvalidGlyphDataException
     */
    private function glyphs(string $fileId, mixed $glyphs): array
    {
        if (!is_array($glyphs) || ($glyphs !== [] && array_is_list($glyphs))) {
            $this->fail($fileId, 'holds no glyphs object');
        }
        $read = [];
        foreach ($glyphs as $name => $paths) {
            $name = $this->name($fileId, (string) $name);
            if (!is_array($paths) || $paths === [] || !array_is_list($paths)) {
                $this->fail($fileId, sprintf('draws the glyph "%s" with no list of paths', $name));
            }
            $read[$name] = array_map(fn (mixed $path): string => $this->path($fileId, $name, $path), $paths);
        }

        return $read;
    }

    /**
     * The aliases of the file
     *
     * @param string $fileId
     * @param mixed $aliases The decoded `aliases` member, checked here
     * @return array<string, string>
     * @throws InvalidGlyphDataException
     */
    private function aliases(string $fileId, mixed $aliases): array
    {
        if (!is_array($aliases) || ($aliases !== [] && array_is_list($aliases))) {
            $this->fail($fileId, 'holds an aliases member that is not an object');
        }
        $read = [];
        foreach ($aliases as $alias => $glyph) {
            $read[$this->name($fileId, (string) $alias)] = $this->name($fileId, $glyph);
        }

        return $read;
    }

    /**
     * A glyph name or alias, refused unless it has the form of one
     *
     * @param string $fileId
     * @param mixed $name
     * @return string
     * @throws InvalidGlyphDataException
     */
    private function name(string $fileId, mixed $name): string
    {
        if (!is_string($name) || preg_match(IconSetInterface::NAME_PATTERN, $name) !== 1) {
            $this->fail($fileId, sprintf(
                'holds "%s", which is not a glyph name',
                is_scalar($name) ? (string) $name : get_debug_type($name)
            ));
        }

        return $name;
    }

    /**
     * One path of a glyph, refused unless it is path data
     *
     * @param string $fileId
     * @param string $name
     * @param mixed $path
     * @return string
     * @throws InvalidGlyphDataException
     */
    private function path(string $fileId, string $name, mixed $path): string
    {
        if (!is_string($path) || preg_match(IconSetInterface::PATH_PATTERN, $path) !== 1) {
            $this->fail($fileId, sprintf('draws the glyph "%s" with something that is not path data', $name));
        }

        return $path;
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
