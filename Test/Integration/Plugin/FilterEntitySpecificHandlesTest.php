<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Integration\Plugin;

use Hryvinskyi\PageLayoutManager\Model\EntitySpecificHandleRulePool;
use Hryvinskyi\PageLayoutManager\Test\Integration\Fixture\AllowsListedHandles;
use Hryvinskyi\PageLayoutManager\Test\Integration\RequiresTheModule;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The layout handles of a storefront page, as the container builds the page: which entity-specific handles Magento
 * adds for each setting of the store and for a rule another module registered, that every other handle stays, that a
 * page losing a handle is named after its page layout, and that a rule pool that cannot be built fails no page.
 *
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
class FilterEntitySpecificHandlesTest extends TestCase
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
    public function testOutOfTheBoxAPageGetsNoEntitySpecificHandleAndKeepsEveryOther(): void
    {
        $handles = $this->handlesOfAProductPageAfter(static function (Page $page): void {
            $page->addPageLayoutHandles(['type' => 'simple'], null, false);
            $page->addPageLayoutHandles(['id' => 42, 'sku' => 'abc'], 'catalog_category_view');
        });

        self::assertContains('catalog_product_view', $handles);
        self::assertContains('catalog_product_view_type_simple', $handles);
        self::assertContains('catalog_category_view', $handles);
        self::assertNotContains('catalog_category_view_id_42', $handles);
        self::assertNotContains('catalog_category_view_sku_abc', $handles);
    }

    /**
     * @magentoConfigFixture hryvinskyi_page_layout/entity_specific/enabled 1
     * @return void
     */
    public function testAStoreThatAllowsEntitySpecificHandlesGetsThemAll(): void
    {
        $handles = $this->handlesOfAProductPageAfter(static function (Page $page): void {
            $page->addPageLayoutHandles(['id' => 42, 'sku' => 'abc']);
        });

        self::assertContains('catalog_product_view_id_42', $handles);
        self::assertContains('catalog_product_view_sku_abc', $handles);
    }

    /**
     * @return void
     */
    public function testARuleOfThePoolKeepsTheHandlesItAllowsUnderTheNamesMagentoGivesThem(): void
    {
        $this->addRuleAllowing(['catalog_product_view_sku_abc', 'catalog_category_view_selectable_5_summer']);

        $handles = $this->handlesOfAProductPageAfter(static function (Page $page): void {
            $page->addPageLayoutHandles(['id' => 42, 'sku' => 'abc']);
            $page->addPageLayoutHandles(
                ['selectable' => ['handle' => 'catalog_category_view', 'value' => '5_summer']]
            );
        });

        self::assertContains('catalog_product_view_sku_abc', $handles);
        self::assertContains('catalog_category_view_selectable_5_summer', $handles);
        self::assertNotContains('catalog_product_view_id_42', $handles);
    }

    /**
     * When the parameter that named the handle is dropped, Magento still builds the allowed handle on that handle
     *
     * @return void
     */
    public function testARuleKeepsAHandleBuiltOnAHandleThatADroppedParameterNamed(): void
    {
        $this->addRuleAllowing(['catalog_category_view_id_42']);

        $handles = $this->handlesOfAProductPageAfter(static function (Page $page): void {
            $page->addPageLayoutHandles(
                ['selectable' => ['handle' => 'catalog_category_view', 'value' => '5_summer'], 'id' => 42]
            );
        });

        self::assertContains('catalog_category_view_id_42', $handles);
        self::assertNotContains('catalog_category_view_selectable_5_summer', $handles);
        self::assertNotContains('catalog_product_view_id_42', $handles);
    }

    /**
     * @return void
     */
    public function testAPageThatLosesItsHandleIsNamedAfterThePageLayoutSetForIt(): void
    {
        $handles = $this->handlesOfAProductPageAfter(static function (Page $page): void {
            $page->getConfig()->setPageLayout('1column');
            $page->addPageLayoutHandles(['id' => 42]);
        });

        self::assertContains('catalog_product_view_page_layout_1column', $handles);
        self::assertNotContains('catalog_product_view_id_42', $handles);
    }

    /**
     * @return void
     */
    public function testARulePoolThatCannotBeBuiltLeavesThePageEveryHandleItAskedFor(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objectManager);
        $objectManager->configure([
            EntitySpecificHandleRulePool::class => [
                'arguments' => ['rules' => ['not_a_rule' => ['instance' => \stdClass::class]]],
            ],
        ]);

        $handles = $this->handlesOfAProductPageAfter(static function (Page $page): void {
            $page->addPageLayoutHandles(['id' => 42]);
        });

        self::assertContains('catalog_product_view_id_42', $handles);
    }

    /**
     * @magentoConfigFixture hryvinskyi_page_layout/entity_specific/enabled_only_specific 0
     * @return void
     */
    public function testAStoreThatDoesNotKeepWhatRulesAllowGetsNoEntitySpecificHandle(): void
    {
        $this->addRuleAllowing(['catalog_product_view_sku_abc']);

        $handles = $this->handlesOfAProductPageAfter(static function (Page $page): void {
            $page->addPageLayoutHandles(['id' => 42, 'sku' => 'abc']);
        });

        self::assertContains('catalog_product_view', $handles);
        self::assertNotContains('catalog_product_view_sku_abc', $handles);
    }

    /**
     * Add a rule to the pool the way another module's `di.xml` does: an item of the pool's `rules` argument
     *
     * @param list<string> $handles the names of the handles the rule allows
     * @return void
     */
    private function addRuleAllowing(array $handles): void
    {
        $objectManager = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objectManager);
        $objectManager->configure([
            AllowsListedHandles::class => ['arguments' => ['names' => $handles]],
            EntitySpecificHandleRulePool::class => [
                'arguments' => ['rules' => ['test_rule' => ['instance' => AllowsListedHandles::class]]],
            ],
        ]);
    }

    /**
     * The layout handles of a newly created product page once the calls were made on it
     *
     * @param callable(Page): void $calls
     * @return array<mixed>
     */
    private function handlesOfAProductPageAfter(callable $calls): array
    {
        $request = Bootstrap::getObjectManager()->get(RequestInterface::class);
        self::assertInstanceOf(Http::class, $request);
        $request->setRouteName('catalog');
        $request->setControllerName('product');
        $request->setActionName('view');

        $pages = Bootstrap::getObjectManager()->get(PageFactory::class);
        self::assertInstanceOf(PageFactory::class, $pages);
        $page = $pages->create();
        self::assertInstanceOf(Page::class, $page);
        $calls($page);

        return $page->getLayout()->getUpdate()->getHandles();
    }
}
