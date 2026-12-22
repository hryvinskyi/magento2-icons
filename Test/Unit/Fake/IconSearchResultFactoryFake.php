<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\Icons\Test\Unit\Fake;

use Hryvinskyi\Icons\Api\Data\IconSearchResultInterface;
use Hryvinskyi\Icons\Api\Data\IconSearchResultInterfaceFactory;
use Hryvinskyi\Icons\Model\Data\IconSearchResult;

/**
 * Creates search results as the factory the container generates does, without the container
 */
class IconSearchResultFactoryFake extends IconSearchResultInterfaceFactory
{
    /**
     * The container is not asked for anything
     */
    public function __construct()
    {
    }

    /**
     * @inheritDoc
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data = []): IconSearchResultInterface
    {
        return (new \ReflectionClass(IconSearchResult::class))->newInstanceArgs($data);
    }
}
