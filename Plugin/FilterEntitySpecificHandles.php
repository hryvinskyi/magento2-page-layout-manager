<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Plugin;

use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleFilterInterface;
use Magento\Framework\View\Result\Page;
use Psr\Log\LoggerInterface;

/**
 * Hands Magento only the parameters of the entity-specific handles the page keeps
 *
 * A call that is not entity-specific goes on as it was given. An entity-specific call goes on with the parameters
 * the filter keeps, so the default handle of the call is added whatever the filter decides.
 *
 * A page that loses an entity-specific handle shares its layout cache entries with the other pages of its kind, and
 * the page structure kept there was built in the page layout of the first of them. When a page layout was set for
 * the page before the call, the page gets a handle named after it, `<default handle>_page_layout_<page layout>`: pages
 * of one page layout share their entries, pages of another page layout do not. The page layout is written with each
 * character other than a letter, a digit or an underscore as an underscore (`2columns-left` as `2columns_left`): the
 * handle goes to every ESI request of the page, and Magento's ESI endpoint renders nothing for a handle with any other
 * character.
 *
 * `addPageLayoutHandles()` does not throw, and the plugin keeps it so: when the filter fails, with an exception or an
 * error, the call goes on as it was given and the failure is logged.
 */
class FilterEntitySpecificHandles
{
    /**
     * @param EntitySpecificHandleFilterInterface $filter
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly EntitySpecificHandleFilterInterface $filter,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Replace the parameters of an entity-specific call with the ones the page keeps
     *
     * The parameter defaults are the defaults of `addPageLayoutHandles()`: the plugin is called with the arguments
     * the caller passed, and no others.
     *
     * @param Page $subject
     * @param array<mixed> $parameters
     * @param mixed $defaultHandle
     * @param mixed $entitySpecific
     * @return array{array<mixed>, mixed, mixed}|null the arguments the call goes on with; null leaves them as they
     * were given
     */
    public function beforeAddPageLayoutHandles(
        Page $subject,
        array $parameters = [],
        $defaultHandle = null,
        $entitySpecific = true
    ): ?array {
        if (!$entitySpecific) {
            return null;
        }
        $builtOn = $defaultHandle ?: $subject->getDefaultLayoutHandle();
        if (!is_scalar($builtOn) && !$builtOn instanceof \Stringable) {
            return null;
        }
        $builtOn = (string)$builtOn;

        try {
            $kept = $this->filter->filter($parameters, $builtOn);
        } catch (\Throwable $failure) {
            $this->logger->error(
                'Entity-specific layout handles could not be filtered; the page keeps every handle it asked for.',
                ['exception' => $failure]
            );

            return null;
        }
        if (count($kept) < count($parameters)) {
            $this->addPageLayoutHandle($subject, $builtOn);
        }

        return [$kept, $defaultHandle, $entitySpecific];
    }

    /**
     * Give the page a handle named after the page layout set for it, when one is set
     *
     * @param Page $page
     * @param string $builtOn the handle the call builds on
     * @return void
     */
    private function addPageLayoutHandle(Page $page, string $builtOn): void
    {
        $pageLayout = (string)$page->getConfig()->getPageLayout();
        if ($pageLayout !== '') {
            $page->addHandle($builtOn . '_page_layout_' . (string)preg_replace('/[^a-z0-9_]/i', '_', $pageLayout));
        }
    }
}
