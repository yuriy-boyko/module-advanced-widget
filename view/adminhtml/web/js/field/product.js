/**
 * Product fields of a rows table (see js/rows.js): a "Select Product" button opening the product grid of the table
 * (Block\Adminhtml\Product\Widget\Chooser::getMainFormHtml()), and the chosen product's name, SKU and image.
 */
define(['jquery', 'mage/translate', 'Magento_Ui/js/modal/modal'], function ($, $t) {
    'use strict';

    // the input waiting for a product, per product grid (one grid per rows table)
    var targets = {};

    /**
     * @param {jQuery} $input
     * @returns {jQuery}
     */
    function preview($input) {
        return $input.nextAll('.file-uploader-preview');
    }

    /**
     * Shows a product in a field: in the table and, while the "Edit Row" modal is open, in the modal (same name)
     *
     * @param {jQuery} $input
     * @param {{id: String, name: String, sku: String, image: String}} product
     */
    function showProduct($input, product) {
        $('[name="' + $input.attr('name') + '"]').each(function () {
            var $preview = preview($(this));

            $(this).val(product.id).attr('value', product.id);
            $preview.find('.preview-name').text(product.name);
            $preview.find('.preview-sku').text(product.sku);
            $preview.find('.preview-image').attr('src', product.image);
            $preview.toggle(product.id !== '');
        });
    }

    /**
     * The product grid of a rows table, as a slide-out (created once)
     *
     * @param {String} id
     * @returns {jQuery}
     */
    function productGrid(id) {
        var $grid = $('#mageos_modal_product_selection_' + id);

        if (!$grid.data('mageosModal')) {
            $grid.data('mageosModal', true).modal({type: 'slide', responsive: true, innerScroll: true, title: $t('Select Product'), buttons: []});
            // a row of the grid was clicked (Chooser::getRowClickCallback())
            $(window).off('mageos_product_rows_selection' + id).on('mageos_product_rows_selection' + id, function (event) {
                var detail = event.originalEvent.detail;

                if (targets[id]) {
                    showProduct(targets[id], detail);
                }
                $grid.modal('closeModal');
            });
        }

        return $grid;
    }

    /**
     * @param {jQuery} $input
     * @param {String} id
     */
    function bindInput($input, id) {
        $input.prev().off('click').on('click', function () {
            targets[id] = $input;
            productGrid(id).modal('openModal');
        });
        preview($input).find('button.action-remove').first().off('click').on('click', function () {
            showProduct($input, {id: '', name: '', sku: '', image: ''});
        });
    }

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        (control.productFields || []).forEach(function (name) {
            var $input = $('#' + (isModal ? 'edit_' : '') + name + '_' + htmlId + '_' + name + '_' + index),
                $rowInput = $('#' + name + '_' + htmlId + '_' + name + '_' + index),
                $rowPreview = preview($rowInput);

            if (!$input.length) {
                return;
            }
            if (isModal && $input.val() !== '') {
                // the modal shows the product of the row
                preview($input).find('.preview-name').text($rowPreview.find('.preview-name').text());
                preview($input).find('.preview-sku').text($rowPreview.find('.preview-sku').text());
                preview($input).find('.preview-image').attr('src', $rowPreview.find('.preview-image').attr('src'));
            }
            preview($input).toggle($input.val() !== '');
            bindInput($input, id);
        });
    };
});
