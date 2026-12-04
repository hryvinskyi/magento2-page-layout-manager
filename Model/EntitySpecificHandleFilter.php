<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Model;

use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleConfigInterface;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleFactoryInterface;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleFilterInterface;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleRuleInterface;

/**
 * Keeps every entity-specific handle, none, or the ones a rule allows, as the store is set
 *
 * While the store allows entity-specific handles, every parameter goes on to Magento. While it does not, a parameter
 * goes on only when the store keeps the handles rules allow and a rule allows the handle Magento would build from it.
 *
 * The handle of a parameter is built the way Magento builds it: on the default handle of the call, or on the handle
 * the latest parameter named, followed by the parameter and its value. A parameter Magento cannot build a handle from
 * is never kept: an object that is not array-accessible, a value that cannot be written as a string, or a handle
 * named by such a value. When a parameter is dropped from a call in which one names a handle, each parameter that
 * goes on names its own handle, so Magento builds exactly the names the rules allowed.
 */
class EntitySpecificHandleFilter implements EntitySpecificHandleFilterInterface
{
    /**
     * @param EntitySpecificHandleConfigInterface $config
     * @param EntitySpecificHandleRuleInterface $rule
     * @param EntitySpecificHandleFactoryInterface $handles
     */
    public function __construct(
        private readonly EntitySpecificHandleConfigInterface $config,
        private readonly EntitySpecificHandleRuleInterface $rule,
        private readonly EntitySpecificHandleFactoryInterface $handles
    ) {
    }

    /**
     * @inheritDoc
     */
    public function filter(array $parameters, string $defaultHandle): array
    {
        if ($this->config->areEntitySpecificHandlesAllowed()) {
            return $parameters;
        }
        if (!$this->config->areRulesApplied()) {
            return [];
        }

        $kept = [];
        $keptNamingTheirHandle = [];
        $handleIsNamed = false;
        $handle = $defaultHandle;
        foreach ($parameters as $parameter => $given) {
            $value = $given;
            if (is_array($given) || $given instanceof \ArrayAccess) {
                $named = $given['handle'] ?? null;
                if ($named !== null) {
                    if (!$this->canBeWritten($named)) {
                        continue;
                    }
                    $handle = (string)$named;
                    $handleIsNamed = true;
                }
                $value = $given['value'] ?? $given;
            } elseif (is_object($given)) {
                continue;
            }
            if (!$this->canBeWritten($value)) {
                continue;
            }
            $value = (string)$value;
            if (!$this->rule->allows($this->handles->create($handle, (string)$parameter, $value))) {
                continue;
            }
            $kept[$parameter] = $given;
            $keptNamingTheirHandle[$parameter] = ['handle' => $handle, 'value' => $value];
        }

        return $handleIsNamed && count($kept) < count($parameters) ? $keptNamingTheirHandle : $kept;
    }

    /**
     * Whether Magento can write the value into a handle name
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true scalar|\Stringable|null $value
     */
    private function canBeWritten(mixed $value): bool
    {
        return is_scalar($value) || $value === null || $value instanceof \Stringable;
    }
}
