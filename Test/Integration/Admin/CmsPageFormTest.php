<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Integration\Admin;

use Hryvinskyi\PageLayoutManager\Test\Integration\RequiresTheModule;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Framework\View\Element\UiComponentInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The CMS page form of the admin, as the UI component factory builds it: the layout of a page cannot be chosen, and
 * the field says why.
 *
 * @magentoAppArea adminhtml
 */
class CmsPageFormTest extends TestCase
{
    use RequiresTheModule;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->skipUnlessTheModuleIsEnabled();
    }

    /**
     * @return void
     */
    public function testTheLayoutFieldIsSwitchedOffAndSaysWhy(): void
    {
        $components = Bootstrap::getObjectManager()->get(UiComponentFactory::class);
        self::assertInstanceOf(UiComponentFactory::class, $components);
        $design = $components->create('cms_page_form')->getComponent('design');
        self::assertInstanceOf(UiComponentInterface::class, $design);
        $layout = $design->getComponent('page_layout');
        self::assertInstanceOf(UiComponentInterface::class, $layout);

        $config = $layout->getData('config');
        self::assertIsArray($config);
        self::assertTrue($config['disabled'] ?? null);
        $notice = $config['notice'] ?? null;
        self::assertTrue(is_string($notice) || $notice instanceof \Stringable);
        self::assertNotSame('', trim((string)$notice));
        self::assertSame('page_layout', $config['dataScope'] ?? null);
    }
}
