<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Model;

use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * The settings as the store configuration holds them, in the default scope
 */
class EntitySpecificHandleConfig implements EntitySpecificHandleConfigInterface
{
    private const XML_PATH_ALLOWED = 'hryvinskyi_page_layout/entity_specific/enabled';
    private const XML_PATH_RULES_APPLIED = 'hryvinskyi_page_layout/entity_specific/enabled_only_specific';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function areEntitySpecificHandlesAllowed(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ALLOWED);
    }

    /**
     * @inheritDoc
     */
    public function areRulesApplied(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_RULES_APPLIED);
    }
}
