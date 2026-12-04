# MageOS AdvancedWidget Module for Magento

Add configurable multi-row CMS Widgets with image picker component, product picker component, select fields and much more.

---

## Overview

The **AdvancedWidget** module allows you to define multi-row CMS widgets.
These features combined with MageOS_PageBuilderWidget module (that is explicit dependency) make finally possible to develop custom pagebuilder components with own preview and a large set of configurations.
Complex pagebuilder ui components development is no more needed.


## 🚀 Features

> 1) This module let you specify Title separators inside widgets
   ![title section](./doc/title-section_screenshot.png)

> 2) This module let you specify multiple "repeatable" sections where you can specify unlimited rows inside widgets
   ![repeatable section](./doc/repeatable-section_screenshot.png)
>
>> 2.1) Each item field can receive a dedicated tooltip
   ![repeatable section](./doc/repeatable-section-tooltip_screenshot.png)
> 
>> 2.2) Each field is validated and ask to be required for compilation
   ![repeatable section](./doc/repeatable-section-validation_screenshot.png)
>
>> 2.3) Items can be sorted
   ![repeatable section](./doc/repeatable-section-sorter_screenshot.png)
> 
>> 2.4) You can specify whether a field is editable directly in the main box or whether it must be edited in the detail modal.
   ![repeatable section](./doc/repeatable-section-row_screenshot.png)
 
> 3) Row item images fields are available
   ![image field](./doc/image-field_screenshot.png)
   ![image field selection](./doc/image-field-selection_screenshot.png)

> 4) Row item select fields are available
   ![select field](./doc/select-field_screenshot.png)

> 5) Row item product fields are available
   ![product field](./doc/product-field_screenshot.png)
   ![product field selection](./doc/product-field-selection_screenshot.png) 

> 6) Row item wysiwyg and colorpicker fields are also available (see the field reference below)


## 📖 Field reference

Two kinds of fields exist:

1. **Widget parameter fields** — declared in your module's `etc/widget.xml` as `xsi:type="block"` parameters pointing at a renderer class from `MageOS\AdvancedWidget\Block\WidgetField\*`. On the frontend the value arrives as plain block data (`$block->getData('name')`).
2. **Repeatable row fields** — declared in PHP inside a `Rows` subclass; editors can add, sort and delete unlimited rows, each row containing these fields.

### Widget parameter fields

#### Image — `Block\WidgetField\Image`

Renders a text input with a "Choose Image..." button that opens the Magento media gallery browser. Stores the **media-relative path** (e.g. `wysiwyg/hero/image.jpg`) as a plain string.

```xml
<parameter name="image" sort_order="10" required="true" visible="true" xsi:type="block">
    <label translate="true">Image</label>
    <block class="MageOS\AdvancedWidget\Block\WidgetField\Image">
        <data>
            <item name="button" xsi:type="array">
                <item name="open" xsi:type="string">Choose image...</item>
            </item>
        </data>
    </block>
</parameter>
```

On the frontend, resolve the stored value with `$block->getImageUrl('image')` (from `Block\Widgets\AbstractColumns`). The
media gallery inserts the path with the media folder (`/media/wysiwyg/hero/image.jpg`); `getImageUrl()` and
`getImageUrlByPath()` accept that, a media-relative path, a `{{media url="..."}}` directive and absolute or CDN URLs, and
always return a full URL of the store's media base.

How the insert works: the image fields (this one and the `image` row field) open the media gallery with the request
parameter `widget/1`. Only for such a gallery the module replaces the insert action (`advanced_widget/image/chooser`) and
allows static URLs, because a widget parameter can't hold a `{{media}}` directive. Every other editor (CMS pages and
blocks, product and category descriptions, Page Builder) keeps Magento's own insert and the "Use Static URLs for Media
Content in WYSIWYG" setting. A custom field that opens the gallery should add the same parameter
(`MageOS\AdvancedWidget\Model\WidgetFieldRequest::PARAM`).

#### TextArea — `Block\WidgetField\TextArea`

Plain multi-line text input (no HTML editor). Line breaks are preserved in the stored value. On the frontend print it with
`$block->getTextWithBreaks('description')` (escaped, line breaks as `<br />`) or escape `$block->getText('description')` yourself.

```xml
<parameter name="description" sort_order="20" required="false" visible="true" xsi:type="block">
    <label translate="true">Description</label>
    <block class="MageOS\AdvancedWidget\Block\WidgetField\TextArea"/>
</parameter>
```

#### WYSIWYG — `Block\WidgetField\Wysiwyg`

Full TinyMCE editor (variables and images enabled, nested widgets disabled). On the frontend print it with
`$block->getHtml('content')`: it returns the HTML as the editor entered it, sanitized against an allow-list (see
[Reading values on the frontend](#reading-values-on-the-frontend)). Don't print `getData('content')` directly: the value
can arrive HTML-escaped (see the same section).

Images inserted with the media gallery are `{{media url="..."}}` directives in the editor's HTML. The CMS filter doesn't
process directives inside a widget parameter, so `getHtml()` and `getRowHtml()` turn them into URLs of the store's media
base.

> **Upgrading from 1.2.x:** up to 1.2.5 the module forced static media URLs in every editor, so with Magento's new media
> gallery an inserted image was stored as a URL. Now it is stored as a `{{media url="..."}}` directive (unless "Use Static
> URLs for Media Content in WYSIWYG" is enabled). Templates that print a WYSIWYG parameter without `getHtml()` /
> `getRowHtml()`, for example `html_entity_decode($block->getData('content'))`, print the directive as text, and newly
> inserted images don't show. Values saved before are not affected. Update such templates to `getHtml()`; a block that
> doesn't extend `AbstractColumns` can extend it, or use `MageOS\AdvancedWidget\Model\FieldValue::html()` with the store's
> media URL, or pass the decoded value through `Magento\Cms\Model\Template\FilterProvider`.

```xml
<parameter name="content" sort_order="30" required="false" visible="true" xsi:type="block">
    <label translate="true">Rich content</label>
    <block class="MageOS\AdvancedWidget\Block\WidgetField\Wysiwyg"/>
</parameter>
```

#### Title separator — `Block\Adminhtml\Renderer\Title`

Purely visual: renders a heading/divider inside the widget form to group fields. It stores no meaningful value — the displayed text comes from the parameter's `<description>`. Don't read this parameter on the frontend.

```xml
<parameter name="section_title" sort_order="40" required="false" visible="true" xsi:type="block">
    <label translate="true"> </label>
    <description translate="true"><![CDATA[<h2>Content</h2><hr/>]]></description>
    <block class="MageOS\AdvancedWidget\Block\Adminhtml\Renderer\Title"/>
</parameter>
```

`Block\WidgetField\Title` is the form element renderer this block installs; it can't be used in `widget.xml` itself (the
widget form fails to load).

#### Repeatable rows — `Block\WidgetField\Rows`

The headline feature: unlimited sortable rows, each with its own field set. A parameter is repeatable when its block is a `Rows` subclass (or a virtual type of one); the save plugin (`Plugin\SaveRepeatableItems`) finds such parameters in the widget configuration, so the name is free. Start it with `repeatable_` anyway: that is the fallback when the widget configuration isn't available, and it keeps the parameter recognisable. A widget can have several repeatable parameters, each with its own `Rows` subclass. Repeatable parameters work in widget directives (CMS content, the Page Builder CMS Widget element) and in widget instances (Content > Widgets); a block reads them the same way in both with `getRepeatableField()`.

```xml
<parameter name="repeatable_items" xsi:type="block" sort_order="50" required="false" visible="true">
    <label translate="true">Items</label>
    <block class="Vendor\Module\Block\Widget\Repeatable\CardItem"/>
</parameter>
```

### Repeatable row fields

Extend `MageOS\AdvancedWidget\Block\WidgetField\Rows` and fill the `$rows` property — an ordered map of `field_key => config`:

```php
class CardItem extends \MageOS\AdvancedWidget\Block\WidgetField\Rows
{
    protected $rows = [
        'title' => [
            'label' => 'Title',
            'type' => 'text',
            'required' => true,
            'preview' => true,
        ],
        'image' => [
            'label' => 'Image',
            'type' => 'image',
            'preview' => true,
        ],
        'style' => [
            'label' => 'Card style',
            'type' => 'select',
            'options' => [
                'light' => 'Light',
                'dark' => 'Dark',
            ],
            'preview' => false,
        ],
        'background' => [
            'label' => 'Background color',
            'type' => 'colorpicker',
            'default' => '#1E88E5',
            'description' => 'Shown as a tooltip next to the field.',
            'preview' => false,
        ],
    ];
}
```

#### Row config keys

| Key | Meaning |
| --- | --- |
| `label` | Admin label for the field |
| `type` | One of the row field types below |
| `required` | Adds admin-side validation on the row |
| `preview` | `true` → editable directly in the collapsed row list; `false` → only in the row's edit modal |
| `description` | Tooltip text next to the field (a note in the edit modal). Simple formatting tags and links work (`<strong>`, `<em>`, `<br>`, `<code>`, `<a href>`, ...); everything else is escaped or removed |
| `options` | `value => label` map, `select` type only |
| `default` | Starting color for a `colorpicker` field, e.g. `#FF0000` or `rgba(0,0,0,1)`; falls back to `#FFFFFF` |

#### Row field types

| Type | Admin control | Stored value |
| --- | --- | --- |
| `text` | Single-line text input | Plain string |
| `textarea` | Multi-line text input | Plain string, line breaks preserved (print with `getRowText()`) |
| `select` | Dropdown built from the `options` map | The selected option value |
| `image` | Media gallery browser button | Image path as the media gallery inserts it (resolve with `getImageUrlByPath()`) |
| `product` | Product chooser grid | Product **ID** — see below |
| `wysiwyg` | TinyMCE editor in the row modal | HTML string (print with `getRowHtml()`) |
| `colorpicker` | [JSColor](https://jscolor.com/) picker (rgba format); starting color set via the row's `default` key | CSS color string, e.g. `rgba(255,255,255,1)` |

Notes:

- `text` and `textarea` are built in; `select`, `image`, `product`, `wysiwyg` and `colorpicker` are registered as custom field types in `etc/adminhtml/di.xml` (the `customFields` argument of `Block\Adminhtml\Renderer\Repeatable`). Third-party modules can register additional types through the same DI argument — each entry pairs a `type` name with a JS component and a `.phtml` partial.
- **`product`**: the field key must start with `product` (and must not end with `_sku`, `_name` or `_image`) — the admin renderer then auto-populates the sibling display keys `<field>_sku`, `<field>_name` and `<field>_image` for the row list. On the frontend, load the product from the stored ID; `ViewModel\ProductData::getProductById()` does this and pre-resolves `mageos_main_image`, `mageos_swatch_image`, `mageos_small_image` and `mageos_thumb_image` URLs on the product.

### Reading values on the frontend

Extend `MageOS\AdvancedWidget\Block\Widgets\AbstractColumns` in your widget block and print values through its helpers:

```php
<h2><?= $escaper->escapeHtml($block->getText('title')) ?></h2>
<div><?= /* @noEscape */ $block->getTextWithBreaks('description') ?></div>   <!-- TextArea -->
<div><?= /* @noEscape */ $block->getHtml('content') ?></div>                  <!-- WYSIWYG -->
<?php foreach ($block->getRepeatableField('repeatable_items') as $item): ?>
    <h3><?= $escaper->escapeHtml($item['title'] ?? '') ?></h3>
    <p><?= /* @noEscape */ $block->getRowText($item, 'text') ?></p>              <!-- textarea row field -->
    <div><?= /* @noEscape */ $block->getRowHtml($item, 'html') ?></div>          <!-- wysiwyg row field -->
    <img src="<?= $escaper->escapeUrl($block->getImageUrlByPath($item['image'] ?? '')) ?>" alt="">
<?php endforeach; ?>
```

Why the helpers: a value can reach the block HTML-escaped, once or more. The Page Builder "CMS Widget" element
(`mage-os/module-page-builder-widget`) escapes text parameters before it builds the widget directive, and Page Builder stores
the directive as text, which escapes it again; a widget inserted with the editor's "Insert Widget" button or as a widget
instance arrives with fewer layers. The helpers remove every layer (`Model\FieldValue::decode()`), so they work for all of
these. One limitation: an entity typed on purpose (the text `&lt;`) is decoded as well (see "Known limitations").

`getHtml()` and `getRowHtml()` sanitize with HTMLPurifier (part of Magento). The default allow-list keeps the formatting the
editor produces (paragraphs, headings, lists, tables, links, images, `class` and `style`) and removes scripts, event handlers,
iframes and unsafe URLs. Change it with the `allowedHtml` and `allowedSchemes` arguments of `MageOS\AdvancedWidget\Model\FieldValue`
in `di.xml`, or pass `false` as the last argument to get the decoded HTML unsanitized (trusted content only).

Available helpers:

| Method | Purpose |
| --- | --- |
| `getText($field)` | A text parameter as the editor entered it (decoded); escape it for the output context |
| `getTextWithBreaks($field)` | A text parameter escaped for HTML, line breaks as `<br />` (TextArea) |
| `getHtml($field, $sanitize = true)` | An HTML parameter (WYSIWYG), decoded and sanitized, ready to print |
| `getRepeatableField($name)` | Rows of a repeatable parameter: an array of `field => value` arrays, string values decoded. Rows that can't be decoded give an empty list and a warning in the log instead of an error on the page |
| `getRowText($row, $key)` / `getRowHtml($row, $key, $sanitize = true)` | The same as `getTextWithBreaks()` / `getHtml()` for a value of a row |
| `getRepeatableFieldAsObject($name)` | Same rows as `DataObject`s (`$item->getTitle()`) |
| `getImageUrl($field)` / `getImageUrlByPath($path)` | Resolve a stored media-relative path into a full media URL |
| `getPreparedUrl($url)` | A link value for `href`: absolute URLs, `mailto:`/`tel:`, `//host`, `#anchor` and `?query` links stay as typed; a relative path (`about-us`, `/gear/bags.html?x=1`) becomes a store URL with the exact path |
| `getPreparedDescription($field)` | Replace `\EOL` markers with `<br />` |

### How repeatable rows are stored

The rows are saved inside the widget directive (`{{widget ... repeatable_items="..."}}`) in the format of Magento's
`Magento\Widget\Helper\Conditions` (JSON whose reserved characters are replaced). Characters that format can't carry
(backtick, `|`, `^`, braces, `%`, `< > & " '`) are written as JSON unicode escapes inside the strings, so any text an editor
types is kept exactly, and the value is still read by the unchanged `Conditions::decode()`: rows saved by earlier versions are
read as before. Rows saved by versions up to 1.2.5 that contained a backtick or `|` could not be stored correctly; when such
a value can't be read, the admin form shows the field empty with a note, and saving the widget replaces it.

### Known limitations

Text typed in a WYSIWYG field (top-level or row) that looks like a tag, such as `<b>`, becomes a real tag on the page: the
editor stores it as `&lt;b&gt;`, and the helpers remove every escaping layer a value arrives with (see "Reading values on
the frontend"), so the entity that was meant as text is decoded too. In a text or TextArea field, a typed entity shows as
its character: `&amp;` shows as `&`.

Quotes, braces, `%` sequences and line breaks in top-level values are kept in the CMS Widget element and with the
editor's "Insert Widget" button by `mage-os/module-page-builder-widget` (see its README, "Values Magento's directive parser
would change").

 
## 🔧 Installation

1. Install it into your Mage-OS/Magento 2 project with composer:
    ```
    composer require mage-os/module-advanced-widget
    ```

2. Enable module
    ```
    bin/magento module:enable MageOS_AdvancedWidget
    bin/magento setup:upgrade
    ```

3. Deploy the admin styles. The rows table (drag handle, full-width layout) is styled by the module's admin LESS, which
   is part of the admin `styles.css`. In production mode `bin/magento setup:static-content:deploy` includes it. In
   developer mode an admin `styles.css` compiled before the module was installed is not compiled again: delete it
   (`pub/static/adminhtml/Magento/backend/*/css/styles.css` and `var/view_preprocessed/pub/static/adminhtml`) so it is
   rebuilt on the next admin page.

## 🤝 Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.


## 📄 License

The MIT License (MIT). Please see [License File](LICENSE) for more information.

### Attribution

This software uses Open Source software. See the [ATTRIBUTION](ATTRIBUTION.md) page for these projects.
