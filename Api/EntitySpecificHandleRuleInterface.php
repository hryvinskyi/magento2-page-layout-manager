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
 * Decides whether the page being built keeps one of its entity-specific layout handles
 *
 * A rule is one entry of the rule pool, `Hryvinskyi\PageLayoutManager\Model\EntitySpecificHandleRulePool`. Another
 * module adds a rule by adding an item to the pool's `rules` argument in its global `etc/di.xml`. An area `di.xml`
 * (`etc/frontend/di.xml`, …) that names the argument replaces the whole list in that area instead of adding to it.
 *
 * A handle is kept when any rule of the pool allows it, so a rule answers only for the pages it knows and refuses
 * every other handle. Rules are asked only while the store does not allow every entity-specific handle and keeps the
 * handles rules allow.
 *
 * @api
 */
interface EntitySpecificHandleRuleInterface
{
    /**
     * Whether the page being built keeps the handle
     *
     * @param EntitySpecificHandleInterface $handle
     * @return bool
     * @throws \Throwable a rule that fails stops the filtering of the call: Magento adds every handle the call asked
     * for, and the failure is logged
     */
    public function allows(EntitySpecificHandleInterface $handle): bool;
}
