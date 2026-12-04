<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Model;

use Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterface;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleRuleInterface;

/**
 * The rules other modules add: a handle is kept when one of them allows it
 *
 * Each module that owns pages which need their entity-specific handles contributes a rule to the `rules` argument,
 * under a name of its own. An item set to null takes the rule of that name out of the pool.
 *
 * The rules are asked in the order of the pool until one allows the handle. A rule that fails is reported with its
 * name in the pool, its class and the handle it was asked about, and the failure as the cause.
 */
class EntitySpecificHandleRulePool implements EntitySpecificHandleRuleInterface
{
    /**
     * @var array<EntitySpecificHandleRuleInterface> the rules by the name their module gave them
     */
    private readonly array $rules;

    /**
     * @param array<mixed> $rules the rules, each under the name its module gave it
     * @throws \InvalidArgumentException for a pool that holds something that is neither a rule nor null
     */
    public function __construct(array $rules = [])
    {
        $pool = [];
        foreach ($rules as $name => $rule) {
            if ($rule === null) {
                continue;
            }
            if (!$rule instanceof EntitySpecificHandleRuleInterface) {
                throw new \InvalidArgumentException(
                    sprintf('The entity-specific handle rule "%s" does not implement the rule contract.', $name)
                );
            }
            $pool[$name] = $rule;
        }
        $this->rules = $pool;
    }

    /**
     * @inheritDoc
     *
     * @throws \RuntimeException when a rule fails, naming the rule, with the failure as its previous exception
     */
    public function allows(EntitySpecificHandleInterface $handle): bool
    {
        foreach ($this->rules as $name => $rule) {
            try {
                $allows = $rule->allows($handle);
            } catch (\Throwable $failure) {
                throw new \RuntimeException(
                    sprintf(
                        'The entity-specific handle rule "%s" (%s) failed on the handle "%s".',
                        $name,
                        get_class($rule),
                        $handle->getName()
                    ),
                    0,
                    $failure
                );
            }
            if ($allows) {
                return true;
            }
        }

        return false;
    }
}
