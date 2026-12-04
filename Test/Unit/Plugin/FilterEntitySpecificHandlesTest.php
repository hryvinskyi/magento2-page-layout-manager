<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Unit\Plugin;

use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleFilterInterface;
use Hryvinskyi\PageLayoutManager\Plugin\FilterEntitySpecificHandles;
use Magento\Framework\View\Page\Config;
use Magento\Framework\View\Result\Page;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Only an entity-specific call is filtered: it goes on with what the filter keeps of its parameters, and as it was
 * given when the filter fails. A page that loses a handle gets one named after the page layout set for it. The plugin
 * answers with the arguments the call goes on with; null leaves them as given.
 */
class FilterEntitySpecificHandlesTest extends TestCase
{
    private const PAGE_DEFAULT_HANDLE = 'catalog_product_view';

    /**
     * @return void
     */
    public function testACallThatIsNotEntitySpecificGoesOnAsItWasGiven(): void
    {
        $filter = $this->createStub(EntitySpecificHandleFilterInterface::class);
        $filter->method('filter')->willReturn([]);
        $plugin = new FilterEntitySpecificHandles($filter, $this->createStub(LoggerInterface::class));

        self::assertNull($plugin->beforeAddPageLayoutHandles($this->page(), ['type' => 'simple'], null, false));
    }

    /**
     * Magento core calls the method with the parameters alone: such a call is entity-specific
     *
     * @return void
     */
    public function testACallThatPassesOnlyItsParametersGoesOnWithWhatTheFilterKeepsOfThemOnThePagesOwnHandle(): void
    {
        self::assertSame(
            [['kept_of' => ['id' => 42], 'built_on' => self::PAGE_DEFAULT_HANDLE], null, true],
            $this->pluginOverAFilterThatReportsWhatItWasGiven()->beforeAddPageLayoutHandles(
                $this->page(),
                ['id' => 42]
            )
        );
    }

    /**
     * @return void
     */
    public function testACallThatNamesItsDefaultHandleIsFilteredOnThatHandleAndKeepsNamingIt(): void
    {
        self::assertSame(
            [['kept_of' => ['id' => 42], 'built_on' => 'catalog_category_view'], 'catalog_category_view', true],
            $this->pluginOverAFilterThatReportsWhatItWasGiven()->beforeAddPageLayoutHandles(
                $this->page(),
                ['id' => 42],
                'catalog_category_view',
                true
            )
        );
    }

    /**
     * A default handle Magento can write as a string is filtered on that string, and goes on as it was given
     *
     * @return void
     */
    public function testADefaultHandleThatCanBeCastToAStringIsFilteredOnItsString(): void
    {
        $defaultHandle = new class implements \Stringable {
            /**
             * @return string
             */
            public function __toString(): string
            {
                return 'catalog_category_view';
            }
        };

        self::assertSame(
            [['kept_of' => ['id' => 42], 'built_on' => 'catalog_category_view'], $defaultHandle, true],
            $this->pluginOverAFilterThatReportsWhatItWasGiven()->beforeAddPageLayoutHandles(
                $this->page(),
                ['id' => 42],
                $defaultHandle
            )
        );
    }

    /**
     * @dataProvider pagesAndWhatTheyLose
     * @param string|null $pageLayout the page layout set for the page
     * @param array<string, mixed> $kept what the filter keeps of `['id' => 42, 'sku' => 'abc']`
     * @param list<string> $expected the handles the plugin adds to the page itself
     * @return void
     */
    public function testAPageThatLosesAHandleGetsOneNamedAfterThePageLayoutSetForIt(
        ?string $pageLayout,
        array $kept,
        array $expected
    ): void {
        $filter = $this->createStub(EntitySpecificHandleFilterInterface::class);
        $filter->method('filter')->willReturn($kept);
        $plugin = new FilterEntitySpecificHandles($filter, $this->createStub(LoggerInterface::class));
        $added = [];
        $page = $this->pageRecordingHandles($pageLayout, $added);

        $plugin->beforeAddPageLayoutHandles($page, ['id' => 42, 'sku' => 'abc']);

        self::assertSame($expected, $added);
    }

    /**
     * @return array<string, array{string|null, array<string, mixed>, list<string>}>
     */
    public static function pagesAndWhatTheyLose(): array
    {
        return [
            'a page layout is set and a handle is lost' => [
                '1column',
                ['sku' => 'abc'],
                ['catalog_product_view_page_layout_1column'],
            ],
            'a page layout whose code holds a character a handle cannot have' => [
                '2columns-left',
                ['sku' => 'abc'],
                ['catalog_product_view_page_layout_2columns_left'],
            ],
            'a page layout is set and no handle is lost' => ['1column', ['id' => 42, 'sku' => 'abc'], []],
            'no page layout is set and a handle is lost' => [null, [], []],
        ];
    }

    /**
     * @dataProvider failures
     * @param \Throwable $failure
     * @return void
     */
    public function testAFilterThatFailsLeavesTheCallAsItWasGivenAndTheFailureIsLogged(\Throwable $failure): void
    {
        $filter = $this->createStub(EntitySpecificHandleFilterInterface::class);
        $filter->method('filter')->willThrowException($failure);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(self::anything(), ['exception' => $failure]);
        $plugin = new FilterEntitySpecificHandles($filter, $logger);

        self::assertNull($plugin->beforeAddPageLayoutHandles($this->page(), ['id' => 42]));
    }

    /**
     * @return array<string, array{\Throwable}>
     */
    public static function failures(): array
    {
        return [
            'an exception' => [new \RuntimeException('A rule failed.')],
            'an error' => [new \TypeError('A rule is broken.')],
        ];
    }

    /**
     * The plugin over a filter whose answer shows the parameters and the default handle it was given
     *
     * @return FilterEntitySpecificHandles
     */
    private function pluginOverAFilterThatReportsWhatItWasGiven(): FilterEntitySpecificHandles
    {
        $filter = $this->createStub(EntitySpecificHandleFilterInterface::class);
        $filter->method('filter')->willReturnCallback(
            static fn (array $parameters, string $defaultHandle): array
                => ['kept_of' => $parameters, 'built_on' => $defaultHandle]
        );

        return new FilterEntitySpecificHandles($filter, $this->createStub(LoggerInterface::class));
    }

    /**
     * A product page with the given page layout set, which records each handle added to it
     *
     * @param string|null $pageLayout
     * @param list<string> $added receives the handles added to the page
     * @param-out list<string> $added
     * @return Page&Stub
     */
    private function pageRecordingHandles(?string $pageLayout, array &$added): Page&Stub
    {
        $config = $this->createStub(Config::class);
        $config->method('getPageLayout')->willReturn($pageLayout);
        $page = $this->page();
        $page->method('getConfig')->willReturn($config);
        $page->method('addHandle')->willReturnCallback(
            static function (string $handle) use (&$added, $page): Page {
                $added[] = $handle;

                return $page;
            }
        );

        return $page;
    }

    /**
     * A page whose own default handle is the product page's
     *
     * @return Page&Stub
     */
    private function page(): Page&Stub
    {
        $page = $this->createStub(Page::class);
        $page->method('getDefaultLayoutHandle')->willReturn(self::PAGE_DEFAULT_HANDLE);

        return $page;
    }
}
