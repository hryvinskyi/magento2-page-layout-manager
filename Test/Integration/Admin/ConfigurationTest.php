<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\PageLayoutManager\Test\Integration\Admin;

use Hryvinskyi\PageLayoutManager\Test\Integration\RequiresTheModule;
use Magento\Config\Model\Config\Structure;
use Magento\Config\Model\Config\Structure\Element\Group;
use Magento\Config\Model\Config\Structure\Element\Section;
use Magento\Config\Model\Config\Structure\ElementInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The module's section of the store configuration, as the admin lists it in the default scope
 *
 * @magentoAppArea adminhtml
 */
class ConfigurationTest extends TestCase
{
    use RequiresTheModule;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        $this->skipUnlessTheModuleIsEnabled();
    }

    /**
     * @return void
     */
    public function testBothSettingsAreListedInTheDefaultScope(): void
    {
        $structure = Bootstrap::getObjectManager()->get(Structure::class);
        self::assertInstanceOf(Structure::class, $structure);
        $section = $structure->getElement('hryvinskyi_page_layout');
        self::assertInstanceOf(Section::class, $section);

        $listed = [];
        foreach ($section->getChildren() as $group) {
            self::assertInstanceOf(Group::class, $group);
            foreach ($group->getChildren() as $field) {
                self::assertInstanceOf(ElementInterface::class, $field);
                $listed[] = $field->getPath();
            }
        }

        self::assertSame(
            [
                'hryvinskyi_page_layout/entity_specific/enabled',
                'hryvinskyi_page_layout/entity_specific/enabled_only_specific',
            ],
            $listed
        );
    }
}
