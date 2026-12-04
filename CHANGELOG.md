# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-04

The module is rebuilt around one extension point, the rule pool. Every class and interface of 1.x is removed; the
README has the steps to move a module that registered a validator. The configuration paths, the ACL resource and the
module name are unchanged.

### Added
- `Api\EntitySpecificHandleRuleInterface` (`@api`): a rule answers whether the page being built keeps one
  entity-specific handle. Rules are items of the `rules` argument of `Model\EntitySpecificHandleRulePool`; a handle is
  kept when a rule allows it, and the rules are asked in the order of the pool until one does. An item set to null
  takes a rule out of the pool.
- `Api\Data\EntitySpecificHandleInterface` (`@api`): the handle a rule is asked about, with its name as Magento adds
  it (`catalog_product_view_id_42`) and its parts: default handle, parameter and value.
- A page that loses an entity-specific handle and has a page layout set for it gets a handle named after the page
  layout, `<default handle>_page_layout_<page layout>`, with each character of the page layout other than a letter, a
  digit or an underscore written as an underscore, as Magento's ESI endpoint requires of a handle.
- A rule that fails is reported with its name in the pool, its class and the handle it was asked about, and what it
  threw as the previous exception.
- A parameter that names the handle it is built on (`['handle' => ..., 'value' => ...]`, the form Magento uses for a
  category's selected layout file on a product page) is offered to the rules under the name Magento builds from it,
  and so is an array-accessible object of that form.
- `i18n/en_US.csv` with the Admin texts, a `LICENSE` file, integration tests, and the configuration of the unit suite,
  PHPStan at level 10 and the Magento coding standard.

### Changed
- Rules decide handle by handle. In 1.x a request validator approved a whole call and a parameter modifier, paired
  with it by its `di.xml` item name, rewrote the parameters of the approved call.
- `Plugin\FilterEntitySpecificHandles` (plugin `hryvinskyi_page_layout_manager_filter_entity_specific_handles`) is a
  before-plugin on `Magento\Framework\View\Result\Page::addPageLayoutHandles()`. It replaces the around-plugin
  `hryvinskyi_layout_handle_manager`.
- The rule pool and its rules are built when the first handle is asked about, so never while every handle is allowed.
- A parameter Magento cannot build a handle from (an object that is not array-accessible, a value that cannot be
  written as a string) is never kept by a rule.
- On the storefront a CMS page reports no layout of its own through one plugin,
  `Plugin\UseThemeLayoutForCmsPages` (`hryvinskyi_page_layout_manager_use_theme_layout_for_cms_pages`), an
  after-plugin on `Magento\Cms\Model\Page::getPageLayout()` registered in the `frontend` and `graphql` areas. The
  Admin, the web API and the command line read the layout that is stored, so Magento's check of the design permission
  on a CMS page compares stored layouts again.
- The CMS page form declares only what the module changes in the **Layout** field: it is switched off and carries a
  notice. The rest of the field comes from `Magento_Cms`.
- The settings are named **Allow Entity-Specific Layout Handles** and **Keep Handles Allowed by Rules**, each with a
  comment that says what **Yes** and **No** do.
- `etc/module.xml` and `composer.json` name every module and package the code and the configuration use:
  `Magento_Backend`, `Magento_Cms`, `Magento_Config`, `Magento_Store`, `Magento_Ui` and `psr/log`.
- PHP 8.1 – 8.5 (`~8.1.0||~8.2.0||~8.3.0||~8.4.0||~8.5.0`).

### Removed
- `Api\RequestValidatorInterface`, `Api\ParameterModifierInterface`, `Api\ModificationResultInterface`,
  `Api\LayoutDecisionInterface`, `Api\LayoutHandleStrategyInterface`, `Api\LayoutHandleConfigInterface` and their
  implementations `Model\Strategy\ValidatorStrategy`, `Model\ModificationResult`, `Model\LayoutDecision` and
  `Model\Config\LayoutHandleConfig`.
- A rule cannot add a parameter to a call or change its default handle, as a parameter modifier could.
- `Plugin\Cms\Model\Page\DisablePageLayoutGetters`: `getData('page_layout')` and `getData('custom_page_layout')` of a
  CMS page return what is stored. The storefront applies a page's layout only through `getPageLayout()`.
- `Plugin\Cms\Helper\Page\DisableEntitySpecificLayout`: it reset the layout of the page configuration after
  `prepareResultPage()` had already built the layout, so it changed nothing a page showed.

### Fixed
- A product or category page that loses its entity-specific handles and has a page layout of its own no longer takes
  the page structure of a page of another page layout from the layout cache.
- A call whose entity-specific handles are all dropped still adds its default handle. In 1.x such a call did not
  reach Magento, so a default handle named only in that call was lost with them.
- A rule pool that cannot be built no longer fails every page that asks for entity-specific handles: the failure is
  logged and the pages keep every handle they ask for.
- An exception thrown by Magento or by a later plugin inside `addPageLayoutHandles()` is no longer caught by the
  module, logged as its own and answered by calling the method a second time. Only a failure of the rule pool or of a
  rule is caught: the call goes on as it was given, and the failure is logged with its exception.
- The two settings are listed on the configuration page. In 1.x their group was hidden in every scope, and they could
  be set from the command line only.

## [1.0.6] - 2026-01-19

### Fixed
- The CMS page plugins answer with an empty string, not null, for `getPageLayout()`, `getData('page_layout')` and
  `getData('custom_page_layout')`.

## [1.0.5] - 2026-01-13

### Changed
- Refactored `DisablePageLayoutGetters::aroundGetData()` to `afterGetData()` for better performance
- Changed from around plugin (which wraps execution) to after plugin (which modifies result)
- Updated method signature to use `$result` parameter instead of `callable $proceed`
- Simplified plugin logic to directly return null for custom_page_layout requests

### Improved
- Reduced plugin overhead by switching from around to after interceptor
- More efficient execution path for getData() calls

## [1.0.4] - 2026-01-13

### Added
- **NEW**: `DisablePageLayoutGetters` plugin for CMS pages - Forces page layout getters to return null
- Added `afterGetPageLayout()` plugin method to intercept and nullify page layout retrieval
- Added `aroundGetData()` plugin method to prevent custom_page_layout data from being returned

### Changed
- CMS pages now have their getPageLayout() method intercepted to always return null
- Custom page layout data access via getData('custom_page_layout') now returns null
- Updated di.xml to register DisablePageLayoutGetters plugin on Magento\Cms\Model\Page

### Fixed
- Prevents entity-specific layout handles from being applied at runtime for CMS pages
- Further reduces cache bloat by ensuring no page-specific layout data is used

## [1.0.3] - 2025-11-04

### Changed
- `DisableEntitySpecificLayout::afterPrepareResultPage()` no longer declares the types of the result and of the page id.

## [1.0.2]

### Added
- **NEW**: `DisableEntitySpecificLayout` plugin for CMS pages - Prevents entity-specific page layouts from being applied to CMS pages
- **NEW**: UI component modification to disable page_layout field in CMS page admin form with informative message

### Changed
- CMS page layout field now displays as disabled (grayed out) in admin panel
- Added notice message explaining that entity-specific layout selection has been removed

### Fixed
- Prevented CMS pages from using entity-specific layouts on frontend, ensuring only global/theme-level layouts are used

## [1.0.1]

### Added
- **NEW**: `ParameterModifierInterface` - Interface for parameter modification logic
- **NEW**: `ModificationResultInterface` - Interface for parameter modification results
- **NEW**: `ModificationResult` - Value object for parameter modification results
- **NEW**: `LayoutDecisionInterface` - Interface for layout decision value objects
- **NEW**: `LayoutDecision` - Immutable value object representing layout decisions
