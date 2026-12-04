<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Api\Data;

/**
 * One entity-specific layout handle a page asks Magento to add
 *
 * Magento builds the handle from the default handle of the call, a parameter and its value, joined by underscores:
 * `catalog_product_view`, `id` and `42` give `catalog_product_view_id_42`.
 *
 * @api
 */
interface EntitySpecificHandleInterface
{
    /**
     * The handle as Magento adds it, such as `catalog_product_view_id_42`
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The handle the parameter is appended to, such as `catalog_product_view`
     *
     * @return string
     */
    public function getDefaultHandle(): string;

    /**
     * The parameter, such as `id`
     *
     * @return string
     */
    public function getParameter(): string;

    /**
     * The value of the parameter as the handle spells it, such as `42`
     *
     * @return string
     */
    public function getValue(): string;
}
