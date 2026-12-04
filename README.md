# Hryvinskyi_PageLayoutManager

Keeps the layout cache of Magento Open Source and Adobe Commerce small. Magento adds a layout handle for each product,
category and CMS page and stores separate layout cache entries for every one of them. This module leaves those handles
out, except the ones a rule of another module allows.

This guide is for the developer who installs the module on a store and decides which pages keep their handles.

## The problem

When Magento builds a page, `Magento\Framework\View\Result\Page::addPageLayoutHandles()` adds *entity-specific*
handles to it: `catalog_product_view_id_42`, `catalog_product_view_sku_24-MB01`, `catalog_category_view_id_7`,
`cms_page_view_id_about-us`. The layout cache stores the merged layout and the page structure under a key made of all
the handles of a page, so each product, category and CMS page gets cache entries of its own. On a store with a large
catalog and several store views these entries fill the cache.

Without its entity-specific handles a page shares its cache entries with every page that has the same other handles.
What one entity has of its own is then either lost or served to the others:

- **Lost:** a layout file named for the entity (`catalog_category_view_id_7.xml`), a layout file chosen for it in
  **Custom Layout Update**, and a widget shown on specific products or categories, which Magento stores for the handle
  of each of them.
- **Served to the others:** Layout Update XML stored on a CMS page or a product. Magento still applies such XML on
  stores that set it before version 2.3.4, and the XML of the first page rendered is cached for all of them.

These pages need a rule that keeps their handle. Two kinds of per-entity layout stay apart without one:

- a page layout set for a product or category (**Layout** in its **Design** settings): the module gives such a page a
  handle named after its page layout ([How it works](#how-it-works));
- Layout Update XML stored on a category: Magento adds a handle for it, `catalog_category_view_layout_update_<sha1>`.

CMS pages are laid out by the theme alone ([CMS pages](#cms-pages)).

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 – 2.4.9
- PHP 8.1 – 8.5

## Installation

Every command in this guide runs in the Magento root, as the user that owns the Magento files. The SQL statements run
in the store's database; add the table prefix where the store uses one.

### Before you enable the module

With its default settings the module adds no entity-specific handle. Find the pages that depend on one, and release a
rule for them ([Keep the handles of the pages that need them](#keep-the-handles-of-the-pages-that-need-them)) together
with the module.

1. Layout files named for one entity:

   ```bash
   find app/design app/code vendor -path '*/layout/*' -not -path '*/adminhtml/*' \( -name '*_id_*.xml' -o -name '*_sku_*.xml' -o -name '*_selectable_*.xml' \)
   ```

2. Widgets and other layout updates stored for one entity. In the Admin these are the widgets of **Content** >
   **Elements** > **Widgets** whose **Display on** lists specific products or categories.

   ```sql
   SELECT DISTINCT handle FROM layout_update WHERE handle REGEXP '_(id|sku|selectable)_';
   ```

3. Layout Update XML stored on CMS pages and products:

   ```sql
   SELECT page_id, identifier FROM cms_page
   WHERE COALESCE(layout_update_xml, '') <> '' OR COALESCE(custom_layout_update_xml, '') <> '';

   SELECT COUNT(*) FROM catalog_product_entity_text v
   JOIN eav_attribute a ON a.attribute_id = v.attribute_id
   JOIN eav_entity_type t ON t.entity_type_id = a.entity_type_id
   WHERE t.entity_type_code = 'catalog_product' AND a.attribute_code = 'custom_layout_update'
   AND COALESCE(v.value, '') <> '';
   ```

4. The layout of CMS pages. The storefront stops applying the layout stored for each CMS page ([CMS
   pages](#cms-pages)). Magento's own themes set no layout for CMS pages, so they fall back to `3columns` from
   `default.xml` of `Magento_Theme`. Set the layout CMS pages should have in the theme first, for example
   `<page layout="1column" …>` in `Magento_Cms/layout/cms_page_view.xml`. The home page and the 404 page carry that
   handle too, after their own, so the layout set there applies to them as well.

### Install

```bash
composer require hryvinskyi/magento2-page-layout-manager:"^2.0"
bin/magento module:enable Hryvinskyi_PageLayoutManager
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento setup:static-content:deploy -f  # production mode only
bin/magento cache:flush
```

Check that the module is enabled:

```bash
bin/magento module:status Hryvinskyi_PageLayoutManager
```

```text
Hryvinskyi_PageLayoutManager : Module is enabled
```

The module has no database schema.

## How it works

`addPageLayoutHandles()` takes parameters, a default handle and a flag that says whether the handles are
entity-specific. It builds one handle from each parameter: the default handle, the parameter and its value, joined by
underscores. A call that does not name a default handle builds on the default handle of the page, which is its full
action name (`catalog_product_view`).

| Page | Entity-specific handles Magento asks for |
|---|---|
| Product page | `catalog_product_view_id_<id>`, `catalog_product_view_sku_<sku>` |
| Category page | `catalog_category_view_id_<id>` |
| CMS page | `cms_page_view_id_<identifier>`; on the home page `cms_index_index_id_<identifier>`, on the 404 page `cms_noroute_index_id_<identifier>` |
| A layout file selected in **Custom Layout Update** | `catalog_product_view_selectable_<sku>_<file>`, `catalog_category_view_selectable_<id>_<file>`, `cms_page_view_selectable_<identifier>_<file>` |

A SKU is URL-encoded in a handle, and a slash in a CMS page identifier becomes an underscore. Other modules add
handles of their own in the same way.

`Plugin\FilterEntitySpecificHandles` is a before-plugin on `addPageLayoutHandles()`, registered in every area. For a
call that is entity-specific it decides which parameters go on to Magento:

1. While **Allow Entity-Specific Layout Handles** is **Yes**, all of them, as Magento adds them without the module.
2. While it is **No** and **Keep Handles Allowed by Rules** is **Yes**, a parameter goes on when a rule of the rule pool
   allows the handle Magento would build from it.
3. While both are **No**, none.

The default handle of the call is added in every case, and a call that is not entity-specific is not touched.

When a parameter is left out and a page layout was set for the page before the call, the page also gets a handle named
after the page layout: `<default handle>_page_layout_<page layout>`, such as
`catalog_category_view_page_layout_2columns_left`. Pages that share their cache entries then share their page layout
too. Magento's product and category pages set the **Layout** of their **Design** settings before they ask for their
handles. In the handle, each character of the page layout other than a letter, a digit or an underscore is written as
an underscore: the handle goes to every ESI request of the page, and Magento's ESI endpoint renders nothing for a
handle with any other character.

A rule is a class of another module that implements `Api\EntitySpecificHandleRuleInterface`. A handle is kept when a
rule of the pool allows it. The rules are asked in the order of the pool until one allows the handle, so a rule
answers only for the pages it knows and refuses every other handle.

### CMS pages

CMS pages are laid out by the theme alone. The layout chosen for one page is not applied, whatever the settings are:

- On the storefront a CMS page reports no layout of its own, so it is rendered in the layout its layout handles give
  it: `cms_page_view` of the theme, or the page's own layout file when a rule keeps its handle. The home page and the
  404 page carry `cms_page_view` after their own handle (`cms_index_index`, `cms_noroute_index`), so a layout set in
  `cms_page_view` applies to them too. `Plugin\UseThemeLayoutForCmsPages`, an after-plugin on
  `Magento\Cms\Model\Page::getPageLayout()`, answers with an empty string in the `frontend` and `graphql` areas.
- In the Admin, the **Layout** field of the CMS page form (**Content** > **Elements** > **Pages**, **Design**) is
  switched off and says why. The inline editor of the page grid still saves a layout, and the storefront does not
  apply it either. **Default Page Layout** (**Stores** > **Settings** > **Configuration** > **General** > **Web** >
  **Default Layouts**) only fills in the field of a new page.
- The Admin, the web API and the command line read the layout that is stored for the page. The module does not
  change stored data.

## Reference

### Settings

**Stores** > **Settings** > **Configuration** > **Advanced** > **Hryvinskyi Page Layout Manager** >
**Entity-Specific Layout Handles**. Both settings are set in the default scope only. An admin user needs the
**Stores** > **Settings** > **Configuration** > **Hryvinskyi Page Layout Manager** resource
(`Hryvinskyi_PageLayoutManager::config`) to see the section.

| Setting | Path | Default | Effect |
|---|---|---|---|
| **Allow Entity-Specific Layout Handles** | `hryvinskyi_page_layout/entity_specific/enabled` | **No** (`0`) | **Yes**: Magento adds every entity-specific handle. **No**: the handles are left out, except as the next setting says. |
| **Keep Handles Allowed by Rules** | `hryvinskyi_page_layout/entity_specific/enabled_only_specific` | **Yes** (`1`) | Shown while the first setting is **No**. **Yes**: a handle is added when a rule allows it. **No**: no entity-specific handle is added, and the rules are not asked. |

A change shows on a page once the page is built again: refresh the page cache after it. From the command line, with
the stored value (`1` or `0`):

```bash
bin/magento config:set hryvinskyi_page_layout/entity_specific/enabled 1
bin/magento cache:flush
```

Add `--lock-env` or `--lock-config` where the store keeps its configuration in files.

### Rule pool

| | |
|---|---|
| Contract | `Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleRuleInterface`, one method: `allows(EntitySpecificHandleInterface $handle): bool` |
| Registration | An item of the `rules` argument of `Hryvinskyi\PageLayoutManager\Model\EntitySpecificHandleRulePool`, in a global `etc/di.xml`, under a name of its own. An item set to null takes the rule of that name out. |
| When it is asked | For each entity-specific handle of a call, while **Allow Entity-Specific Layout Handles** is **No** and **Keep Handles Allowed by Rules** is **Yes**. The pool and its rules are built when the first handle is asked about. |
| How answers combine | A handle is kept when a rule allows it. The rules are asked in the order of the pool until one allows the handle. |
| The handle | `Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterface`: `getName()` is the whole handle (`catalog_category_view_id_7`); `getDefaultHandle()`, `getParameter()` and `getValue()` are its parts (`catalog_category_view`, `id`, `7`), all strings |
| Failures | An exception or an error while the pool and its rules are built, or while a rule answers, stops the filtering of that call: Magento adds every handle the call asked for, and the failure is written to `var/log/exception.log` ([Troubleshooting](#troubleshooting)) |
| Stability | Both interfaces are marked `@api` |

## Recipes

### Keep the handles of the pages that need them

You need a module of your own that declares `Hryvinskyi_PageLayoutManager` in the `<sequence>` of its
`etc/module.xml` and `hryvinskyi/magento2-page-layout-manager` in its `composer.json`.

1. Write the rule. It is asked about one handle at a time, while the page is being built, and answers whether the
   page keeps it. This one keeps the layout files of two CMS pages:

   ```php
   <?php

   declare(strict_types=1);

   namespace Vendor\Module\Model;

   use Hryvinskyi\PageLayoutManager\Api\Data\EntitySpecificHandleInterface;
   use Hryvinskyi\PageLayoutManager\Api\EntitySpecificHandleRuleInterface;

   class KeepsServicePageHandles implements EntitySpecificHandleRuleInterface
   {
       private const HANDLES = ['cms_page_view_id_customer-service', 'cms_page_view_id_delivery'];

       public function allows(EntitySpecificHandleInterface $handle): bool
       {
           return in_array($handle->getName(), self::HANDLES, true);
       }
   }
   ```

2. Add it to the pool in the **global** `etc/di.xml` of your module, under a name of its own:

   ```xml
   <type name="Hryvinskyi\PageLayoutManager\Model\EntitySpecificHandleRulePool">
       <arguments>
           <argument name="rules" xsi:type="array">
               <item name="vendor_module_service_pages" xsi:type="object">Vendor\Module\Model\KeepsServicePageHandles</item>
           </argument>
       </arguments>
   </type>
   ```

3. Run `bin/magento setup:di:compile` in production mode, then `bin/magento cache:flush`.

The pages `customer-service` and `delivery` get their `cms_page_view_id_…` handle again, and their layout files are
applied. Every other page stays without entity-specific handles.

A rule may decide by anything it can read. For a call that names no default handle, `getDefaultHandle()` is the full
action name of the page. A rule that needs more injects it, such as `Magento\Framework\App\Request\Http` for the
request. The rule is called for every entity-specific handle of every page Magento builds, so keep it cheap.

### Take a rule of another module out

Set the item of that rule to null in the global `etc/di.xml` of a module that is loaded after the one that added it:

```xml
<type name="Hryvinskyi\PageLayoutManager\Model\EntitySpecificHandleRulePool">
    <arguments>
        <argument name="rules" xsi:type="array">
            <item name="vendor_module_service_pages" xsi:type="null"/>
        </argument>
    </arguments>
</type>
```

### Get Magento's own behaviour back without disabling the module

Set **Allow Entity-Specific Layout Handles** to **Yes**, save, and refresh the page cache. Every entity-specific handle
is added again and the rules are not asked. CMS pages still report no layout of their own on the storefront.

## Troubleshooting

**A layout file named for one product, category or page is not applied.** Its handle is entity-specific and no rule
allows it. Register a rule that allows the handle ([Keep the handles of the pages that need
them](#keep-the-handles-of-the-pages-that-need-them)). The same holds for a layout file selected in **Custom Layout
Update**: its handle contains `_selectable_`.

**A widget shown on specific products or categories is missing.** Magento stores such a widget for the handle of each
product (`catalog_product_view_id_<id>`) or category (`catalog_category_view_id_<id>`). Register a rule that allows
those handles.

**A CMS page or a product shows the Layout Update XML of another one.** The pages share their cache entries, and the
XML of the first page rendered is served to the others. Register a rule that keeps the `id` handle of each page or
product that has XML of its own ([Before you enable the module](#before-you-enable-the-module), step 3).

**A product or category is shown in the page layout of another one.** Its page layout was set after the page asked for
its handles, so it has no handle named after its page layout. Register a rule that keeps the handle of these pages.

**A rule is registered, and its handle is still missing.** Check, in this order:

- **Keep Handles Allowed by Rules** is **Yes** and **Allow Entity-Specific Layout Handles** is **No**.
- The item is in the global `etc/di.xml`. An area file such as `etc/frontend/di.xml` that names the `rules` argument
  replaces the whole list in that area.
- The name the rule compares is the name Magento builds. The home page builds on `cms_index_index` and the 404 page on
  `cms_noroute_index`, not on `cms_page_view`, and a SKU is URL-encoded.
- In production mode, `bin/magento setup:di:compile` ran after the rule was added.

**`var/log/exception.log` holds "Entity-specific layout handles could not be filtered; the page keeps every handle it
asked for."** The page was built with every handle it asked for, as Magento builds it without the module: nothing is
broken for the visitor, but the cache entries of that page are back until the cause is fixed. The exception logged
with the message names the cause:

- `The entity-specific handle rule "<name>" (<class>) failed on the handle "<handle>".` A rule failed. `<name>` is its
  item in the pool, and what it threw follows after `[previous exception]`, with the file and line it was thrown at.
- `The entity-specific handle rule "<name>" does not implement the rule contract.` An item of the pool is not a rule.
  Every page logs this until the item is fixed or removed.

**CMS pages are shown in three columns, or the layout chosen for a CMS page is ignored.** CMS pages are laid out by the
theme ([CMS pages](#cms-pages)). Set their layout in `Magento_Cms/layout/cms_page_view.xml` of the theme; it applies
to the home page and the 404 page too. For a page that needs another layout, the home page included, keep its handle
with a rule and set the layout in the layout file of that page, such as `<page layout="2columns-left" …>` in
`cms_page_view_id_<identifier>.xml` (`cms_index_index_id_<identifier>.xml` for the home page).

## Upgrading from 1.x

2.0.0 replaces every class and interface of 1.x. The configuration paths, the ACL resource and the module name are
the same, so stored settings keep working. Release the modules that registered validators, converted as below, in the
same deploy as the package:

```bash
composer require hryvinskyi/magento2-page-layout-manager:"^2.0"
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento setup:static-content:deploy -f  # production mode only
bin/magento cache:flush
```

Generated code from 1.x calls 1.x plugin classes. `setup:upgrade` deletes `generated/code` unless it runs with
`--keep-generated`; a deploy that keeps generated code compiles again from an empty `generated/code`. A tool that
writes plugin lists into the interceptors it generates keeps them under `generated/` too: empty them before the
compile.

| 1.x | 2.0.0 |
|---|---|
| `Api\RequestValidatorInterface::isRequestAllowed(array $parameters, ?string $defaultHandle, array $context)`: approves a whole call | `Api\EntitySpecificHandleRuleInterface::allows(EntitySpecificHandleInterface $handle)`: allows one handle |
| `Api\ParameterModifierInterface`, `Api\ModificationResultInterface`, `Model\ModificationResult`: change the parameters of an approved call | Removed. A rule keeps a handle by allowing it and drops one by not allowing it. A rule cannot add a parameter or change the default handle. |
| `di.xml` arguments `requestValidators` and `parameterModifiers` of `Model\Strategy\ValidatorStrategy`, paired by item name | `di.xml` argument `rules` of `Model\EntitySpecificHandleRulePool` |
| `Api\LayoutHandleStrategyInterface`, `Api\LayoutDecisionInterface`, `Model\LayoutDecision`, `Api\LayoutHandleConfigInterface` | Removed. What replaces them inside the module (`Api\EntitySpecificHandleFilterInterface`, `Api\EntitySpecificHandleConfigInterface`) is not marked `@api` and may change in a minor release. |
| Plugin `hryvinskyi_layout_handle_manager` (around) | Plugin `hryvinskyi_page_layout_manager_filter_entity_specific_handles` (before) |
| Plugins `hryvinskyi_disable_entity_specific_cms_page_layout` and `hryvinskyi_disable_page_layout_getters`, in every area | Plugin `hryvinskyi_page_layout_manager_use_theme_layout_for_cms_pages`, in the `frontend` and `graphql` areas |

To move a module that registered a validator:

1. Implement `EntitySpecificHandleRuleInterface` in place of `RequestValidatorInterface`. Where the validator read
   `$parameters['<name>']`, allow only when `$handle->getParameter()` is `<name>`, and read the value from
   `$handle->getValue()`, which is always a string. Where it read `$defaultHandle`, read `$handle->getDefaultHandle()`:
   the handle the call builds on, never null. Drop the check of `$context['entity_specific']`: a rule is asked about
   entity-specific handles only.
2. A validator that had a modifier becomes one rule that allows the handles the modifier left in.
3. Move the `di.xml` item from `requestValidators` of `Model\Strategy\ValidatorStrategy` to `rules` of
   `Model\EntitySpecificHandleRulePool`, and delete the `parameterModifiers` item.
4. Move the tests of the validator with it: they call `isRequestAllowed()`, and a test class that loads a 1.x
   interface stops the unit suite it runs in.
5. Run `bin/magento setup:di:compile`. It fails on a class that still implements a 1.x interface. A `di.xml` item
   left on the 1.x class does not fail: it is ignored, and its pages lose their handles.

What a store sees differently after the upgrade:

- A call that is approved in 1.x keeps all of its handles. In 2.0.0 each handle of the call needs a rule that allows it.
- A call whose handles are all dropped still adds its default handle. In 1.x such a call does not reach Magento.
- A product or category page that loses its handles and has a page layout of its own gets a handle named after the
  page layout. In 1.x it shares its page structure with pages of any page layout.
- A rule pool that cannot be built is logged, and the pages keep every handle they ask for. In 1.x every page that asks
  for entity-specific handles fails.
- `getData('page_layout')` and `getData('custom_page_layout')` of a CMS page return what is stored. In 1.x they return
  an empty string. `getPageLayout()` returns an empty string in the `frontend` and `graphql` areas only; in 1.x it does
  so in every area.
- The settings are listed in the Admin. In 1.x their group is hidden, and they are set from the command line only.

## Uninstall

First remove what other modules add to this one: each rule class, its `di.xml` item, and the module's entry in their
`<sequence>` and `composer.json`. Magento refuses to disable a module others depend on, with "Cannot disable
Hryvinskyi_PageLayoutManager because modules depend on it:".

```bash
bin/magento module:disable Hryvinskyi_PageLayoutManager
composer remove hryvinskyi/magento2-page-layout-manager
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento setup:static-content:deploy -f  # production mode only
bin/magento cache:flush
```

The module leaves nothing behind but its two configuration values, when they were saved. This statement deletes them:

```sql
DELETE FROM core_config_data WHERE path LIKE 'hryvinskyi_page_layout/%';
```

A value set with `--lock-env` or `--lock-config` is kept in `app/etc/env.php` or `app/etc/config.php`: delete its
`hryvinskyi_page_layout` entry there.

## Tests

With the module in `app/code/Hryvinskyi/PageLayoutManager`:

- Unit: `vendor/bin/phpunit -c app/code/Hryvinskyi/PageLayoutManager/phpunit.xml.dist`
- Integration, from `dev/tests/integration`:
  `../../../vendor/bin/phpunit ../../../app/code/Hryvinskyi/PageLayoutManager/Test/Integration`.
  The tests skip themselves in an application where the module is not enabled.
- Static analysis: PHPStan at level 10 with `phpstan.neon.dist`, and the Magento coding standard with `phpcs.xml.dist`.

## Versioning

The module follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html). The published surface is
`Api\EntitySpecificHandleRuleInterface`, `Api\Data\EntitySpecificHandleInterface` (both marked `@api`), the class name
and the `rules` argument of `Model\EntitySpecificHandleRulePool`, the two configuration paths and the ACL resource.
Changes are listed in [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).
