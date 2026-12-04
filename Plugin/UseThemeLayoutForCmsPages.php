<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Plugin;

use Magento\Cms\Model\Page;

/**
 * On the storefront a CMS page reports no layout of its own, so it is rendered in the layout of the theme
 *
 * CMS pages without their entity-specific handle share one layout cache entry, and that entry holds the page
 * structure of the layout the first of them was rendered in. A layout chosen for one page would then be served to
 * every page that shares the entry.
 *
 * The plugin is registered in the storefront areas only, so the admin and the web API read the layout that is stored.
 */
class UseThemeLayoutForCmsPages
{
    /**
     * Answer that the page has no layout of its own
     *
     * @param Page $subject
     * @param string|null $result
     * @return string
     */
    public function afterGetPageLayout(Page $subject, $result): string
    {
        return '';
    }
}
