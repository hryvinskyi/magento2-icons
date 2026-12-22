<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Fake;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;

/**
 * Module directories by module name, as a test lays them out
 */
class ModuleDirectories implements ComponentRegistrarInterface
{
    /**
     * @param array<string, string> $modules Module name → its directory
     */
    public function __construct(private readonly array $modules)
    {
    }

    /**
     * @inheritDoc
     *
     * @return array<string, string>
     */
    public function getPaths($type)
    {
        return $type === ComponentRegistrar::MODULE ? $this->modules : [];
    }

    /**
     * @inheritDoc
     */
    public function getPath($type, $componentName)
    {
        return $type === ComponentRegistrar::MODULE ? ($this->modules[$componentName] ?? null) : null;
    }
}
