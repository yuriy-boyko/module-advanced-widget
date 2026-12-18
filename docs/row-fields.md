# Row fields: how they work

For developers who change the rows table or add a field type. Using the fields in a widget is described in the
[README](../README.md#repeatable-row-fields).

## From the row class to the saved value

1. A `Rows` subclass declares the fields (`type`, `label`, `required`, `preview`...).
2. `Block\Adminhtml\Renderer\Repeatable` renders the table. `getRowsConfig()` gives `js/rows.js` its JSON config: the row
   templates, the saved rows (`getValues()`), the URLs and the components of the custom field types.
3. `js/rows.js` adds the rows, the "Edit Row" modal, "Add Row" and "Add Products", and calls the components.
4. Every field is an input named `parameters[<parameter>][<index>][<field>]`. Only these inputs are saved. Anything else
   in a row (names, SKUs, images, paths) is only for display and is looked up again when the form opens.
5. `Plugin\SaveRepeatableItems` and `Plugin\WidgetInstanceRepeatableItems` encode the rows
   (`Model\RepeatableValueEncoder`).

## Custom field types

`text` and `textarea` are part of the row templates. The other types are entries of the `customFields` argument of
`Repeatable` in `etc/adminhtml/di.xml`:

| Key | Meaning |
| --- | --- |
| item name | `control[<item name>]` lists the row fields of this type in the component |
| `type` | The `type` a row field declares |
| `component` | The RequireJS component, called for every row and for the "Edit Row" modal |
| `template` | The input, used in the table and in the modal (`isModal`) |
| `dataTmpl` | Suffixes of display keys the template prints (`product`: `_name`, `_sku`, `_image`) |
| `mainFormHtmlBlock` | A block printed once per table (the grid of `product`) |

Rules for a component:

- The table and the modal have their own input. The modal's value is written to the row when the modal is saved:
  `rows.js` sets the input and triggers `changeValue` on it.
- Set the modal's values on `mageos_row_modal_edit_<htmlId>`, before the modal opens. The call with `isModal` comes after
  the opening animation and would overwrite what was entered meanwhile.
- Register listeners on `window` once per table.
- Don't use the class `action-delete` inside a row: `rows.js` deletes the row on a click on it.

## Select options

`Repeatable::addCustomField()` turns the `source_model` of a `select` field into its `options` before the template is
rendered, with Magento's `ArrayPool`, as Magento does for widget parameters. An array in `options` is a group. A saved value
that is not in the options is added to the select by `js/field/select.js`, so it isn't lost when the widget is saved.

## Products

| | `product` | `products` |
| --- | --- | --- |
| Saved value | one id: `12` | ids in order: `12,45,7` |
| Component | `js/field/product.js` | `js/field/products.js` |
| Grid | printed with the form, a click chooses | loaded when opened, with checkboxes |
| Storefront | `ProductData::getProductById()` | `ProductData::getProductsByIds()` |

`js/product-selection.js` is the grid with checkboxes, used by `products` and by "Add Products" (a new row for each ticked
product, filling the first `product` field):

- The grid only knows the products of its current page, so the script keeps the ticked ones itself, in the order they were
  ticked, and ticks them again after every load (`gridinit`).
- The grid is requested each time it opens and removed when it closes: no extra grid in the form, and never two grids with
  the same checkbox ids.
- The checkbox column has no filter, because the server doesn't know the ticked products
  (`Product\Widget\Chooser::addColumn()`).
- `existingIds` are shown ticked and disabled ("Add Products": no duplicates). `selected` are ticked and can be unticked
  (`products`).

A product that was deleted keeps its id in the saved value and is shown as "Product ID ... not found". The storefront
helpers skip it.

The component of `products` is built by `js/field/selection-list.js`, which is shared with the category fields.

## Categories

| | `category` | `categories` |
| --- | --- | --- |
| Saved value | one id: `12` | ids in order: `12,45,7` |
| Component | `js/field/category.js` | `js/field/categories.js` |
| Tree | a click chooses | checkboxes |
| Storefront | `CategoryData::getCategoryById()` | `CategoryData::getCategoriesByIds()` |

- `js/category-selection.js` is the tree (jsTree) in a slide-out. The whole tree is requested each time it opens
  (`Controller\Adminhtml\Category\Widget\Tree`, `Model\CategoryList::getTree()`), so the search finds every category.
- Magento's own category chooser isn't used: with checkboxes it disables the anchor categories and sorts the ids, it has
  no search, and it needs the catalog categories permission.
- Category names are text (`force_text`), never HTML.
- A selected category that isn't in the tree any more stays selected until it is removed from the list.

`js/field/selection-list.js` (button, list, drag, remove, "Edit Row") is the base of `products`, `category`,
`categories`, `row` and `rows`. For another type of entity, write a component like `js/field/categories.js` with its own slide-out, use
`field/selection.phtml` as the template (add the button label there), and give the list its data as `<field>_items`
(`{id, name, detail, image}`) in `Repeatable::getValues()`.

## Linked rows

| | `row` | `rows` |
| --- | --- | --- |
| Saved value | one row id | row ids in order, separated by commas |
| Component | `js/field/row.js` | `js/field/rows.js` |
| Storefront | `AbstractColumns::getLinkedRows()` | the same |

- `js/rows.js` gives every row an `_id` (a hidden input) when it is added, also a row that was saved without one or with
  an id another row of the table already has. `data-id` of the table row is only its index in the open form.
- Both components come from `js/field/linked-rows.js`. Nothing about the linked rows is saved or sent by the server: their
  names are read from the other table, found in the same form by `data-rows-parameter`. It doesn't matter which table is
  ready first.
- A table triggers `mageosRowsChange` when a row is added, changed in the modal or deleted. The lists are then drawn again,
  and links to a deleted row are removed.
- `js/row-selection.js` is the slide-out with the rows.

## Tests

`Test/Unit/Block/Adminhtml/Renderer/RepeatableTest.php` (values for the form), `Test/Unit/ViewModel` (storefront helpers),
`Test/Integration/RowsFieldTest.php` (the rendered table, select options and the grid), `Test/Integration/CategoryListTest.php` (the
tree), `Test/Unit/Block/Widgets/AbstractColumnsTest.php` (linked rows). The scripts have no automated test in this repository: try a change in both forms, Content > Widgets and the CMS Widget element of Page Builder, in the table and in
"Edit Row".
