<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Unit\Model;

use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleRuleInterface;
use Hryvinskyi\PageLayoutManager\Model\Data\EntitySpecificHandle;
use Hryvinskyi\PageLayoutManager\Model\EntitySpecificHandleRulePool;
use PHPUnit\Framework\TestCase;

/**
 * A handle is kept when any rule of the pool allows it; an item set to null is no rule, and anything else that is not
 * a rule keeps the pool from being built. A rule that fails is reported by its name in the pool.
 */
class EntitySpecificHandleRulePoolTest extends TestCase
{
    /**
     * @dataProvider pools
     * @param list<bool|null> $items the answer of each rule of the pool, in its order; null for an item set to null
     * @param bool $expected
     * @return void
     */
    public function testAHandleIsKeptWhenAnyRuleOfThePoolAllowsIt(array $items, bool $expected): void
    {
        $rules = [];
        foreach ($items as $position => $answer) {
            $rules['item_' . $position] = $answer === null ? null : $this->ruleAnswering($answer);
        }
        $pool = new EntitySpecificHandleRulePool($rules);

        self::assertSame($expected, $pool->allows(new EntitySpecificHandle('cms_page_view', 'id', 'home')));
    }

    /**
     * @return array<string, array{list<bool|null>, bool}>
     */
    public static function pools(): array
    {
        return [
            'no rule' => [[], false],
            'no rule allows it' => [[false, false], false],
            'a rule allows it after one that does not' => [[false, true], true],
            'an item set to null beside a rule that allows it' => [[null, true], true],
        ];
    }

    /**
     * @return void
     */
    public function testAPoolHoldingSomethingThatIsNotARuleIsNotBuilt(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EntitySpecificHandleRulePool(['not_a_rule' => new \stdClass()]);
    }

    /**
     * @return void
     */
    public function testARuleThatFailsIsReportedByItsNameWithTheFailureAsTheCause(): void
    {
        $failure = new \LogicException('The rule cannot answer.');
        $failing = $this->createStub(EntitySpecificHandleRuleInterface::class);
        $failing->method('allows')->willThrowException($failure);
        $pool = new EntitySpecificHandleRulePool(['vendor_module_failing_rule' => $failing]);

        $reported = null;
        try {
            $pool->allows(new EntitySpecificHandle('cms_page_view', 'id', 'home'));
        } catch (\RuntimeException $caught) {
            $reported = $caught;
        }

        self::assertInstanceOf(\RuntimeException::class, $reported);
        self::assertStringContainsString('"vendor_module_failing_rule"', $reported->getMessage());
        self::assertStringContainsString('"cms_page_view_id_home"', $reported->getMessage());
        self::assertSame($failure, $reported->getPrevious());
    }

    /**
     * A rule that gives the same answer for every handle
     *
     * @param bool $answer
     * @return EntitySpecificHandleRuleInterface
     */
    private function ruleAnswering(bool $answer): EntitySpecificHandleRuleInterface
    {
        $rule = $this->createStub(EntitySpecificHandleRuleInterface::class);
        $rule->method('allows')->willReturn($answer);

        return $rule;
    }
}
