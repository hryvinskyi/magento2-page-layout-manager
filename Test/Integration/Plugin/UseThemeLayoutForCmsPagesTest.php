<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Integration\Plugin;

use Hryvinskyi\PageLayoutManager\Test\Integration\RequiresTheModule;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Api\GetPageByIdentifierInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\Page\Config as PageConfig;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A CMS page stored with a layout of its own: the storefront shows it in the layout of the theme, a storefront API
 * reports no layout for it, and the admin reads the layout that is stored.
 *
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class UseThemeLayoutForCmsPagesTest extends AbstractController
{
    use RequiresTheModule;

    private const STORED_LAYOUT = '1column';

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->skipUnlessTheModuleIsEnabled();
    }

    /**
     * @magentoAppArea frontend
     * @magentoDataFixture Magento/Cms/_files/pages.php
     * @return void
     */
    public function testTheStorefrontShowsTheCmsPageWithoutApplyingItsOwnLayout(): void
    {
        $this->dispatch('/page100');

        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertStringContainsString('Cms Page 100 Title', $response->getBody());
        $pageConfig = $this->_objectManager->get(PageConfig::class);
        self::assertInstanceOf(PageConfig::class, $pageConfig);
        self::assertNotSame(self::STORED_LAYOUT, $pageConfig->getPageLayout());
    }

    /**
     * @magentoAppArea graphql
     * @magentoDataFixture Magento/Cms/_files/pages.php
     * @return void
     */
    public function testAStorefrontApiReportsNoLayoutForTheCmsPage(): void
    {
        self::assertSame('', $this->cmsPage()->getPageLayout());
    }

    /**
     * @magentoAppArea adminhtml
     * @magentoDataFixture Magento/Cms/_files/pages.php
     * @return void
     */
    public function testTheAdminReadsTheLayoutStoredForTheCmsPage(): void
    {
        self::assertSame(self::STORED_LAYOUT, $this->cmsPage()->getPageLayout());
    }

    /**
     * The fixture page, loaded the way the application loads a CMS page by its identifier
     *
     * @return PageInterface
     */
    private function cmsPage(): PageInterface
    {
        $pages = $this->_objectManager->get(GetPageByIdentifierInterface::class);
        self::assertInstanceOf(GetPageByIdentifierInterface::class, $pages);

        return $pages->execute('page100', 0);
    }
}
