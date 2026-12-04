<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Model\Data;

use Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterface;
use Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterfaceFactory;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleFactoryInterface;

/**
 * The typed handle factory, over the factory the platform generates for the handle's contract
 */
class EntitySpecificHandleFactoryAdapter implements EntitySpecificHandleFactoryInterface
{
    /**
     * @param EntitySpecificHandleInterfaceFactory $generated
     */
    public function __construct(private readonly EntitySpecificHandleInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $defaultHandle, string $parameter, string $value): EntitySpecificHandleInterface
    {
        return $this->generated->create([
            'defaultHandle' => $defaultHandle,
            'parameter' => $parameter,
            'value' => $value,
        ]);
    }
}
