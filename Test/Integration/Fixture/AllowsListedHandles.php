<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Integration\Fixture;

use Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterface;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleRuleInterface;

/**
 * A rule a test adds to the pool: it allows the handles it was given by name
 */
class AllowsListedHandles implements EntitySpecificHandleRuleInterface
{
    /**
     * @param array<string> $names
     */
    public function __construct(private readonly array $names = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function allows(EntitySpecificHandleInterface $handle): bool
    {
        return in_array($handle->getName(), $this->names, true);
    }
}
