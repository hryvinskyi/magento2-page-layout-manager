<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Api;

/**
 * The store's settings for entity-specific layout handles
 */
interface EntitySpecificHandleConfigInterface
{
    /**
     * Whether Magento adds every entity-specific layout handle, as it does without this module
     *
     * @return bool
     */
    public function areEntitySpecificHandlesAllowed(): bool;

    /**
     * Whether a handle a rule allows is kept; read only while not every handle is allowed
     *
     * @return bool
     */
    public function areRulesApplied(): bool;
}
