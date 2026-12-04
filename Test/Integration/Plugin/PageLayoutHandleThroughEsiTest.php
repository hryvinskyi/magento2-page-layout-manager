<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Integration\Plugin;

use Hryvinskyi\PageLayoutManager\Test\Integration\RequiresTheModule;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Serialize\Serializer\Base64Json;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\EntitySpecificHandlesList;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * Magento's ESI endpoint, asked for the top menu with the handles of a page that lost its handle and whose page layout
 * code holds a hyphen: the handle named after the page layout is one the endpoint accepts, so the menu is rendered.
 *
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
class PageLayoutHandleThroughEsiTest extends AbstractController
{
    use RequiresTheModule;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->skipUnlessTheModuleIsEnabled();
    }

    /**
     * @return void
     */
    public function testTheTopMenuIsRenderedForThePageOfAPageLayoutWhoseCodeHasAHyphen(): void
    {
        $handles = $this->handlesAnEsiRequestOfAProductPageCarries('2columns-left');
        $namedAfterThePageLayout = array_filter(
            $handles,
            static fn (string $handle): bool => str_starts_with($handle, 'catalog_product_view_page_layout_')
        );
        self::assertCount(1, $namedAfterThePageLayout);

        $json = $this->_objectManager->get(Json::class);
        self::assertInstanceOf(Json::class, $json);
        $base64Json = $this->_objectManager->get(Base64Json::class);
        self::assertInstanceOf(Base64Json::class, $base64Json);
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setParam('blocks', $json->serialize(['catalog.topnav']));
        $request->setParam('handles', $base64Json->serialize($handles));

        $this->dispatch('page_cache/block/esi');

        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertStringContainsString('<nav class="navigation"', $response->getBody());
    }

    /**
     * The handles a product page with the given page layout hands to its ESI requests once it asked for its own
     *
     * They are the page's handles without its entity-specific ones, as Magento builds the ESI address of a block. The
     * call names the product page's handle itself, so the request of the test, which the ESI request is dispatched on
     * afterwards, stays without a route; the handle of that empty route (`__`) is not a handle of a product page and
     * is left out.
     *
     * @param string $pageLayout
     * @return list<string>
     */
    private function handlesAnEsiRequestOfAProductPageCarries(string $pageLayout): array
    {
        $pages = $this->_objectManager->get(PageFactory::class);
        self::assertInstanceOf(PageFactory::class, $pages);
        $page = $pages->create();
        self::assertInstanceOf(Page::class, $page);
        $page->getConfig()->setPageLayout($pageLayout);
        $page->addPageLayoutHandles(['id' => 42], 'catalog_product_view');
        $entitySpecific = $this->_objectManager->get(EntitySpecificHandlesList::class);
        self::assertInstanceOf(EntitySpecificHandlesList::class, $entitySpecific);

        $handles = [];
        foreach ($page->getLayout()->getUpdate()->getHandles() as $handle) {
            if (is_string($handle) && $handle !== '__' && !in_array($handle, $entitySpecific->getHandles(), true)) {
                $handles[] = $handle;
            }
        }

        return $handles;
    }
}
