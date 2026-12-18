/**
 * Products fields of a rows table (see js/rows.js): several products in one row. The input keeps their ids in order
 * ("12,45,7"); the list shows them, to reorder (drag) or remove, and "Select Products" opens the product grid with
 * checkboxes (js/product-selection.js).
 */
define([
    'jquery',
    'mage/translate',
    'MageOS_AdvancedWidget/js/product-selection',
    'jquery-ui-modules/sortable'
], function ($, $t, productSelection) {
    'use strict';

    // name, SKU and image of every product shown so far, by id: a list is drawn from the ids of its input
    var known = {},
        // per rows table (its rendering id): {open: Function, $input: the input the products are selected for}
        tables = {};

    /**
     * @param {jQuery} $input
     * @returns {Array} product ids, in order
     */
    function idsOf($input) {
        return String($input.val() || '').split(',').map(function (id) {
            return id.trim();
        }).filter(Boolean);
    }

    /**
     * @param {String} id
     * @returns {{id: String, sku: String, name: String, image: String}}
     */
    function productOf(id) {
        return known[id] || {id: id, sku: '', name: $t('Product ID %1 not found').replace('%1', id), image: ''};
    }

    /**
     * Draws the list of a field from the ids of its input, with their number on the button (a long list scrolls)
     *
     * @param {jQuery} $input
     */
    function showProducts($input) {
        var ids = idsOf($input);

        $input.prevAll('button').first().find('span').text(
            $t('Select Products') + (ids.length ? ' (' + ids.length + ')' : '')
        );
        if (ids.length) {
            // the message of a required field that was empty
            $input.removeClass('mage-error').siblings('.mage-error').remove();
        }
        $input.nextAll('.mageos-products-list').empty().append(ids.map(function (id) {
            var product = productOf(id);

            return $('<li></li>').attr({'data-product-id': id, title: $t('Drag to reorder')}).append(
                product.image ? $('<img alt="" width="30" height="30"/>').attr('src', product.image) : null,
                $('<span class="mageos-products-name"></span>').text(product.name)
                    .append($('<small></small>').text(product.sku)),
                $('<button type="button" class="mageos-products-remove"></button>')
                    .attr('title', $t('Delete product'))
                    .append($('<span></span>').text($t('Delete product')))
            );
        }));
    }

    /**
     * @param {jQuery} $input
     * @param {Array} ids
     */
    function setIds($input, ids) {
        $input.val(ids.join(',')).attr('value', ids.join(','));
        showProducts($input);
    }

    /**
     * @param {jQuery} $input
     * @param {Object} table
     */
    function bindInput($input, table) {
        showProducts($input);
        $input.prevAll('button').first().on('click', function () {
            table.$input = $input;
            table.open();
        });
        // the "Edit Row" modal was saved: rows.js wrote its value to the input of the row
        $input.on('changeValue', function () {
            showProducts($input);
        });
        $input.nextAll('.mageos-products-list').on('click', '.mageos-products-remove', function () {
            var removed = $(this).closest('li').attr('data-product-id');

            setIds($input, idsOf($input).filter(function (id) {
                return id !== removed;
            }));
        }).sortable({
            items: '> li',
            tolerance: 'pointer',
            update: function () {
                setIds($input, $(this).children('li').map(function () {
                    return $(this).attr('data-product-id');
                }).get());
            }
        });
    }

    /**
     * Prepares a rows table, once
     *
     * @param {String} htmlId
     * @param {String} id
     * @param {Object} control
     * @returns {Object}
     */
    function tableOf(htmlId, id, control) {
        var table = tables[id];

        if (table) {
            return table;
        }
        table = tables[id] = {$input: $()};
        table.open = productSelection({
            url: control.productGridUrl,
            title: $t('Select Products'),
            buttonLabel: $t('Apply selection (%1)'),
            allowEmpty: true,
            selected: function () {
                return idsOf(table.$input).map(productOf);
            },
            apply: function (products) {
                products.forEach(function (product) {
                    known[product.id] = product;
                });
                setIds(table.$input, products.map(function (product) {
                    return product.id;
                }));
            }
        });
        // the form of the "Edit Row" modal is rendered
        $(window).on('mageos_row_modal_edit_' + htmlId, function (event, detail) {
            control.productsFields.forEach(function (name) {
                var $input = detail.modal.find('#edit_' + name + '_' + htmlId + '_' + name + '_' + detail.index);

                if ($input.length) {
                    bindInput($input, table);
                }
            });
        });

        return table;
    }

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        if (isModal) {
            return;
        }
        (control.productsFields || []).forEach(function (name) {
            var $input = $('#' + name + '_' + htmlId + '_' + name + '_' + index);

            // see Repeatable::getValues()
            (data[name + '_items'] || []).forEach(function (product) {
                known[product.id] = product;
            });
            if ($input.length) {
                bindInput($input, tableOf(htmlId, id, control));
            }
        });
    };
});
