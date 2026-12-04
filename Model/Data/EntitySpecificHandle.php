<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Model\Data;

use Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterface;

/**
 * An entity-specific layout handle, named the way Magento names it
 */
class EntitySpecificHandle implements EntitySpecificHandleInterface
{
    /**
     * @param string $defaultHandle
     * @param string $parameter
     * @param string $value
     */
    public function __construct(
        private readonly string $defaultHandle,
        private readonly string $parameter,
        private readonly string $value
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->defaultHandle . '_' . $this->parameter . '_' . $this->value;
    }

    /**
     * @inheritDoc
     */
    public function getDefaultHandle(): string
    {
        return $this->defaultHandle;
    }

    /**
     * @inheritDoc
     */
    public function getParameter(): string
    {
        return $this->parameter;
    }

    /**
     * @inheritDoc
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
