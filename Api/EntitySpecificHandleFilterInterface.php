<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Api;

/**
 * Which entity-specific layout handles a page keeps
 */
interface EntitySpecificHandleFilterInterface
{
    /**
     * The parameters of an entity-specific `addPageLayoutHandles()` call that go on to Magento
     *
     * Magento builds one handle from each parameter. Its value is a scalar, or an array that holds the value and may
     * name the handle to build on: `['handle' => 'catalog_category_view', 'value' => '5_summer']`.
     *
     * The parameters come back in the order they were given, each as it was given. When a parameter is dropped from a
     * call in which one names a handle, each parameter that comes back names its handle instead:
     * `['handle' => <the handle it is built on>, 'value' => <its value as a string>]`.
     *
     * @param array<mixed> $parameters the parameters as the call gave them
     * @param string $defaultHandle the handle the call builds on
     * @return array<mixed> the parameters of the handles the page keeps
     * @throws \Throwable whatever a rule throws
     */
    public function filter(array $parameters, string $defaultHandle): array;
}
