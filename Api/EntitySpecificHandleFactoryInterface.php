<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Api;

use Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterface;

/**
 * Creates the entity-specific handles the rules are asked about
 */
interface EntitySpecificHandleFactoryInterface
{
    /**
     * The handle Magento builds from a default handle, a parameter and its value
     *
     * @param string $defaultHandle
     * @param string $parameter
     * @param string $value
     * @return EntitySpecificHandleInterface
     */
    public function create(string $defaultHandle, string $parameter, string $value): EntitySpecificHandleInterface;
}
