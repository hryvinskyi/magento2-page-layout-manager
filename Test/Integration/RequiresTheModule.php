<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Integration;

use Magento\Framework\Module\Manager;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Skips a test in an application that has the module on disk but not enabled
 *
 * The module changes how every storefront page is built, so an installation that only develops it keeps it disabled.
 * Its wiring is then absent, and a test of that wiring could only fail for a reason that is not a defect.
 */
trait RequiresTheModule
{
    /**
     * @return void
     */
    private function skipUnlessTheModuleIsEnabled(): void
    {
        $modules = Bootstrap::getObjectManager()->get(Manager::class);
        if (!$modules instanceof Manager || !$modules->isEnabled('Hryvinskyi_PageLayoutManager')) {
            self::markTestSkipped('Hryvinskyi_PageLayoutManager is not enabled in this application.');
        }
    }
}
