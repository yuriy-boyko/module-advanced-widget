# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## Unreleased
### Added
- Frontend helpers in `Block\Widgets\AbstractColumns` for text and HTML parameters: `getText()`, `getTextWithBreaks()`, `getHtml()` (sanitized with HTMLPurifier against a configurable allow-list), and `getRowText()` / `getRowHtml()` for row values. They remove the HTML escaping a value can arrive with (the Page Builder "CMS Widget" element escapes parameters, and Page Builder escapes the stored directive again), so HTML from WYSIWYG fields renders as HTML.
- `Model\RepeatableValueEncoder` and `Model\FieldValue`, the services behind the encoding of rows and the helpers.
- Composer dependency `ezyang/htmlpurifier` (`^4.14`), used by `getHtml()` / `getRowHtml()`. Recent Magento versions already install it, but older ones don't require it.
### Changed
- **Templates that print a WYSIWYG parameter without `getHtml()` / `getRowHtml()` may need an update.** With Magento's new media gallery, images inserted into a WYSIWYG widget field are now stored as `{{media url="..."}}` (static URLs are no longer forced in every editor). Only the helpers (or Magento's page/block filter) turn the directive into a URL; `html_entity_decode($block->getData('content'))` prints it as text. Values saved before are not affected. See the README, "WYSIWYG".
### Fixed
- Rows table: the "Add Row" footer spans every column (it was one column short when all row fields are shown in the table), and the field label sits above the table on the whole width instead of wrapping in the label column.
- README: the admin styles must be deployed after installing (developer mode keeps an admin `styles.css` compiled before the module, without the drag handle icon and the full-width rows).
- Widget instances (Content > Widgets) with a repeatable parameter could not be saved ("Array to string conversion" in `Widget\Instance::generateLayoutUpdateXml()`: Magento joins array parameters with commas). The rows are now encoded while the layout update is generated, as in a widget directive; the instance keeps them as an array (`Plugin\WidgetInstanceRepeatableItems`).
- A row added after deleting another one got the index of an existing row, so one of the two was lost on save. Rows now get an index that is never reused.
- With more than one rows field in a form, the colour pickers were initialised again ("Color picker already installed on this element"); together with the Knockout bindings of the row tooltip, which failed outside Knockout templates, this stopped a re-opened widget instance from saving. The tooltip is now plain markup.
- Rows moved in the admin table kept the index they were created with, so `getRepeatableField()` returned them with keys `2, 0, 1`: `$items[0]` was not the first row, and the order was lost when the rows were passed to JavaScript as JSON. Rows are now saved as a list in the order shown, and `getRepeatableField()` returns a list (also for rows saved before).
- Repeatable parameters are recognised by their `Rows` block instead of the text `repeatable_` anywhere in the name: a multiselect parameter whose name contained it (`show_repeatable_tags`) was stored in the rows format, and a `Rows` parameter with another name wasn't encoded. Without a widget configuration the name must start with `repeatable_`, as documented.
- Row field labels and descriptions with a backslash lost it (`C:\temp\new` showed a tab and a line break instead) in the admin rows table and edit modal: the row templates are now passed to the script as JSON, like every other value printed there. Labels and button texts are HTML-escaped; a description was printed unescaped, it now keeps only simple formatting tags and links (`<strong>`, `<em>`, `<br>`, `<a href>`, ...), and the "Edit Row" modal title and its "Save" button are translatable.
- The module changed the image insert of the media gallery in every admin editor (CMS pages and blocks, product and category descriptions, Page Builder) and forced static media URLs for all of them: images were inserted as `/media/...` paths instead of `{{media url="..."}}` (breaking CDN or moved media URLs), and as `/<img src="media/...">` in textarea mode. The change now applies only to galleries opened from the widget image fields, which pass the new `widget/1` request parameter.
- Image fields stored absolute URLs (`https://shop/media/...`) when another module's `around` plugin on the gallery's `getOnInsertUrl()` doesn't call `$proceed()` (Hyvä Widgets): the insert URL is now set by `WysiwygImagePlugin::afterGetFilebrowserSetupObject()`, which replaces `aroundGetOnInsertUrl()`.
- The widget image insert returned `/https://...` for a media URL on another host (CDN) and a document-relative `src` in textarea mode; it now keeps such URLs and makes the `src` root-relative.
- `getHtml()` / `getRowHtml()` turn `{{media url="..."}}` directives into media URLs: images inserted into a WYSIWYG field showed as broken images.
- Removed `WysiwygImagePlugin::aroundGetImageHtmlDeclaration()`, which was never called (the plugin is declared on the gallery block, the method belongs to the images helper).
- Repeatable rows lost text or could no longer be read when a value contained a backtick, `|`, `^[`, `^]` or `%`: such characters are now stored as JSON unicode escapes. The format is still read by Magento's `Conditions::decode()`, and rows saved by earlier versions are read as before.
- A repeatable value that can't be decoded no longer breaks the storefront page (empty list, warning in the log) or the admin widget form (empty field with a note).
- Text and wysiwyg row fields showed HTML-escaped text when the widget was opened again in the admin.
- A product field in a second rows field of the same form did nothing when a product was clicked in the grid, unless the first rows field also had a row: every rows field printed the product grid with the same element id, so the button always opened the first field's grid, whose selection only the first field listens to. Each rows field now has its own grid (`mageos_modal_product_selection_<id>`).
- Row values printed into the admin form script are JSON-escaped for the script context.
- Image URLs: `getImageUrl()` / `getImageUrlByPath()` gave `.../media//path` and broke absolute URLs; they now accept every form an image field holds (`wysiwyg/a.jpg`, `/media/wysiwyg/a.jpg` as the media gallery inserts it, `{{media url="..."}}`, absolute and CDN URLs).
- Links: `getPreparedUrl()` treated any value containing "http" as absolute, sent `#anchor`, `tel:` and `//host` links through the URL builder, and added a trailing slash (`gear.html/`); it now keeps those as typed and builds store URLs with the exact path.
- Product picker in rows: allowed only to full-access admins (the ACL resource `MageOS_AdvancedWidget::widget_instance` doesn't exist); it now uses `Magento_Widget::widget_instance`, like Magento's widget product chooser.
- A row whose product was deleted was removed from the widget when it was opened again; it is now kept and shows "Product ID … not found". The `<field>_sku/_name/_image` display keys are no longer looked up as product ids. Only the fields a row class declares with type `product` are looked up, so a text field such as `product_label` is no longer read as a product id (fields named `product...` still count when a renderer has no row definitions).
- A row added in the form had no colour picker until the widget was opened again: its colours were stored empty (unless set in the "Edit Row" modal) instead of their `default`, and the next save changed them. The picker now starts with the row. Rows already saved with an empty colour get the default the next time the widget is saved, as before.
- Colorpicker rows started white instead of their `default` colour when the widget was opened again.
- `module.xml` sequence and `composer.json` now list the Magento modules the code uses (Backend, Store, Catalog, Cms, framework).
- README: the title separator is `Block\Adminhtml\Renderer\Title` (`Block\WidgetField\Title` breaks the widget form); WYSIWYG and TextArea output documented with the new helpers.

## 1.2.5
### Fixed
- adminhtml css

## 1.2.4
### Added
- Colorpicker repeatable field: configurable starting color via a `default` row config key (`'default' => '#RRGGBB'` or an `rgba(...)` value). When omitted it still falls back to `#FFFFFF`.
### Fixed
- sync correctly colorpicker values sync between preview and modal
- wysiwyg field now shows a limited number of elements on the toolbar

## 1.2.3
### Fixed
- Remove debugging code

## 1.2.2
### Fixed
- Change declaration for properties

## 1.2.1
### Fixed - Added
- Add wysiwyg and color repeatable component types
- Fix fatal error on redeclaration for properties removing protected attribute from $rawResultFactory and $getInsertImageConten. Thanks to @Sental

## 1.2.0 - 2026-04-21
### Fixed
- PHP 8.5 compatibility: cast nullable values to string before passing to `str_replace`, `strpos`, `str_contains`, `preg_match`, `explode`, `urldecode` and similar string functions to avoid deprecation notices and fatal errors
- Cast nullable values to string/int before using as array index (PHP 8.5 null array key deprecation)
- Replace deprecated `strpos` / `strpos(..., 'http') === false` usages with `str_starts_with` / `str_contains`
- Add `declare(strict_types=1)` and missing return type hints to `Controller/Adminhtml/Image/Chooser`
- Clean up redundant `$this->escaper = $escaper ?: ObjectManager::getInstance()->get(...)` fallback in `Controller/Adminhtml/Product/Widget/Chooser` (constructor already enforces non-null Escaper)

### Changed
- Change remaining `private` promoted/regular properties to `protected` for consistent extensibility across all classes

## 1.1.2
### Fixed
- Fix getRowClickCallback() returning null instead of string when massaction is enabled
- Change private constructor properties to protected for extensibility

## 1.1.1
## Fixed
- Unset missing products from repeatable fields during widget configuration rendering

## 1.1.0
## Updated
- Update composer JSON making the module installable for Magento Opensource also

## 1.0.0
### Added
- First Commit, now is possible to define CMS widgets with multiple row fields!
