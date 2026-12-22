<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Model;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem\DriverInterface;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * Reads a JSON data file from inside the module its file id names; a file id whose path leaves its module is refused
 */
class ModuleJsonReader implements ModuleJsonReaderInterface
{
    /**
     * The form of a file id: a module name, `::`, then a relative path that never steps up
     */
    private const FILE_ID = '#^([A-Z][A-Za-z0-9]*_[A-Z][A-Za-z0-9]*)::'
        . '((?:[A-Za-z0-9_.-]+/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*\.json)$#';

    /**
     * @param ComponentRegistrarInterface $components Finds a module's directory
     * @param DriverInterface $files Reads the file
     * @param SerializerInterface $json Decodes JSON
     */
    public function __construct(
        private readonly ComponentRegistrarInterface $components,
        private readonly DriverInterface $files,
        private readonly SerializerInterface $json
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(string $fileId): array
    {
        if (preg_match(self::FILE_ID, $fileId, $parts) !== 1 || str_contains($parts[2], '..')) {
            $this->fail($fileId, 'is not a module file id (Vendor_Module::path/file.json)');
        }
        $directory = $this->components->getPath(ComponentRegistrar::MODULE, $parts[1]);
        if ($directory === null) {
            $this->fail($fileId, 'names a module that is not installed');
        }
        try {
            $content = $this->files->fileGetContents($directory . '/' . $parts[2]);
            $data = $this->json->unserialize($content);
        } catch (FileSystemException | \InvalidArgumentException $error) {
            $this->fail($fileId, 'cannot be read as JSON: ' . $error->getMessage(), $error);
        }
        if (!is_array($data)) {
            $this->fail($fileId, 'is not a JSON object');
        }

        return $data;
    }

    /**
     * Refuse a file
     *
     * @param string $fileId
     * @param string $problem Completes "The icon data file … "
     * @param \Throwable|null $previous
     * @return never
     * @throws InvalidGlyphDataException Always
     */
    private function fail(string $fileId, string $problem, ?\Throwable $previous = null): never
    {
        throw new InvalidGlyphDataException(sprintf('The icon data file %s %s.', $fileId, $problem), 0, $previous);
    }
}
