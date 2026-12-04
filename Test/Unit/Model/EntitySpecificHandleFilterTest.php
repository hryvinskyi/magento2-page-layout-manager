<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Unit\Model;

use Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterface;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleConfigInterface;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleFactoryInterface;
use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleRuleInterface;
use Hryvinskyi\PageLayoutManager\Model\Data\EntitySpecificHandle;
use Hryvinskyi\PageLayoutManager\Model\EntitySpecificHandleFilter;
use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;

/**
 * The parameters of an entity-specific call that go on to Magento: all of them while the store allows entity-specific
 * handles; otherwise those whose handle a rule allows, and only while the store keeps the handles rules allow.
 */
class EntitySpecificHandleFilterTest extends TestCase
{
    private const DEFAULT_HANDLE = 'catalog_product_view';

    /**
     * @dataProvider settings
     * @param bool $handlesAllowed
     * @param bool $rulesApplied
     * @param array<string, mixed> $expected
     * @return void
     */
    public function testTheSettingsOfTheStoreDecideWhatGoesOn(
        bool $handlesAllowed,
        bool $rulesApplied,
        array $expected
    ): void {
        $filter = $this->filter($handlesAllowed, $rulesApplied, ['catalog_product_view_id_42']);

        self::assertSame($expected, $filter->filter(['id' => 42, 'sku' => 'abc'], self::DEFAULT_HANDLE));
    }

    /**
     * Every pair of the two settings, for a call whose `id` handle is the only one a rule allows
     *
     * While every handle is allowed, the second setting is not read: a store that allows every handle and keeps no
     * handle a rule allows gets every handle.
     *
     * @return array<string, array{bool, bool, array<string, mixed>}>
     */
    public static function settings(): array
    {
        return [
            'handles allowed, rules applied' => [true, true, ['id' => 42, 'sku' => 'abc']],
            'handles allowed, rules not applied' => [true, false, ['id' => 42, 'sku' => 'abc']],
            'handles not allowed, rules applied' => [false, true, ['id' => 42]],
            'handles not allowed, rules not applied' => [false, false, []],
        ];
    }

    /**
     * @dataProvider calls
     * @param array<string, mixed> $parameters
     * @param list<string> $allowedHandles
     * @param array<string, mixed> $expected
     * @return void
     */
    public function testAParameterGoesOnWhenARuleAllowsTheHandleMagentoBuildsFromIt(
        array $parameters,
        array $allowedHandles,
        array $expected
    ): void {
        $filter = $this->filter(false, true, $allowedHandles);

        self::assertSame($expected, $filter->filter($parameters, self::DEFAULT_HANDLE));
    }

    /**
     * The forms a parameter takes, each with the handles a rule allows and what goes on
     *
     * @return array<string, array{array<string, mixed>, list<string>, array<string, mixed>}>
     */
    public static function calls(): array
    {
        $namingItsHandle = ['handle' => 'catalog_category_view', 'value' => '5_summer'];
        $castToString = self::castToString('42');
        $arrayAccessible = new DataObject($namingItsHandle);

        return [
            'a value that names the handle it is built on' => [
                ['selectable' => $namingItsHandle],
                ['catalog_category_view_selectable_5_summer'],
                ['selectable' => $namingItsHandle],
            ],
            'a later parameter is built on the handle an earlier one named' => [
                ['selectable' => $namingItsHandle, 'id' => 42],
                ['catalog_category_view_selectable_5_summer', 'catalog_category_view_id_42'],
                ['selectable' => $namingItsHandle, 'id' => 42],
            ],
            'the parameter that named the handle is dropped, so the one that goes on names it' => [
                ['selectable' => $namingItsHandle, 'id' => 42],
                ['catalog_category_view_id_42'],
                ['id' => ['handle' => 'catalog_category_view', 'value' => '42']],
            ],
            'an array that holds the value and names no handle' => [
                ['id' => ['value' => 42]],
                ['catalog_product_view_id_42'],
                ['id' => ['value' => 42]],
            ],
            'no value, spelled as an empty one' => [
                ['id' => null],
                ['catalog_product_view_id_'],
                ['id' => null],
            ],
            'a value that can be cast to a string, held in an array' => [
                ['id' => ['value' => $castToString]],
                ['catalog_product_view_id_42'],
                ['id' => ['value' => $castToString]],
            ],
            'an array-accessible object that names the handle it is built on' => [
                ['selectable' => $arrayAccessible],
                ['catalog_category_view_selectable_5_summer'],
                ['selectable' => $arrayAccessible],
            ],
        ];
    }

    /**
     * @dataProvider valuesNoHandleNameCanSpell
     * @param mixed $value
     * @return void
     */
    public function testAValueThatCannotBeWrittenIntoAHandleNameIsNeverKeptByARule(mixed $value): void
    {
        $filter = $this->filter(false, true, null);

        self::assertSame(['id' => 42], $filter->filter(['options' => $value, 'id' => 42], self::DEFAULT_HANDLE));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function valuesNoHandleNameCanSpell(): array
    {
        return [
            'an array that holds no value' => [['red', 'blue']],
            'an array whose handle cannot be written' => [['handle' => ['catalog_category_view'], 'value' => '5']],
            'an object that is not array-accessible, even one that can be cast to a string' => [
                self::castToString('red'),
            ],
            'an object that can be neither read as an array nor cast to a string' => [new \stdClass()],
        ];
    }

    /**
     * An object that is not array-accessible and is written as the given text
     *
     * @param string $text
     * @return \Stringable
     */
    private static function castToString(string $text): \Stringable
    {
        return new class ($text) implements \Stringable {
            /**
             * @param string $text
             */
            public function __construct(private readonly string $text)
            {
            }

            /**
             * @return string
             */
            public function __toString(): string
            {
                return $this->text;
            }
        };
    }

    /**
     * The filter of a store with the given settings, whose rule allows the listed handles
     *
     * @param bool $handlesAllowed
     * @param bool $rulesApplied
     * @param list<string>|null $allowedHandles the handle names the rule allows; null for a rule that allows every one
     * @return EntitySpecificHandleFilter
     */
    private function filter(
        bool $handlesAllowed,
        bool $rulesApplied,
        ?array $allowedHandles
    ): EntitySpecificHandleFilter {
        $config = $this->createStub(EntitySpecificHandleConfigInterface::class);
        $config->method('areEntitySpecificHandlesAllowed')->willReturn($handlesAllowed);
        $config->method('areRulesApplied')->willReturn($rulesApplied);

        $rule = $this->createStub(EntitySpecificHandleRuleInterface::class);
        $rule->method('allows')->willReturnCallback(
            static fn (EntitySpecificHandleInterface $handle): bool
                => $allowedHandles === null || in_array($handle->getName(), $allowedHandles, true)
        );

        $handles = $this->createStub(EntitySpecificHandleFactoryInterface::class);
        $handles->method('create')->willReturnCallback(
            static fn (string $defaultHandle, string $parameter, string $value): EntitySpecificHandleInterface
                => new EntitySpecificHandle($defaultHandle, $parameter, $value)
        );

        return new EntitySpecificHandleFilter($config, $rule, $handles);
    }
}
