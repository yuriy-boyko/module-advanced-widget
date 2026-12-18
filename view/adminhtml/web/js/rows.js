/**
 * The rows table of a repeatable widget parameter (Block\Adminhtml\Renderer\Repeatable, renderer.phtml) and its
 * "Edit Row" modal.
 *
 * Custom field types (the "customFields" of the renderer in etc/adminhtml/di.xml) each have a component: a function
 * called with (htmlId, uniqId, control, parameterName, data, index, isModal, modal) for every row added to the table
 * (isModal false) and every time the "Edit Row" modal opens (isModal true, after the modal's form is rendered). `control`
 * is the object below; `control[<customFieldName>]` lists the names of the row fields of that type.
 *
 * Events on window, for custom field components:
 * - `mageos_row_modal_edit_<htmlId>` {modal, data, index}: the modal's form is rendered (before it opens), with the
 *   row's values
 * - `mageos_row_modal_update_customfields_<htmlId>` {detail: {parameterName, index, <field>: value...}}: the modal was
 *   saved and the values were written to the row
 */
define([
    'jquery',
    'mage/template',
    'mage/translate',
    'require',
    'MageOS_AdvancedWidget/js/product-selection',
    'Magento_Ui/js/modal/modal',
    'jquery-ui-modules/sortable',
    'mage/validation',
    'prototype',
    'mage/adminhtml/form',
    'mage/adminhtml/browser'
], function ($, mageTemplate, $t, require, productSelection) {
    'use strict';

    /**
     * The field of a row input: "parameters[items][3][title]" gives "title"
     *
     * @param {String} name
     * @returns {String}
     */
    function fieldOf(name) {
        return name ? name.split('[').pop().split(']')[0] : '';
    }

    /**
     * @param {Object} config see Repeatable::getRowsConfig()
     */
    return function (config) {
        var htmlId = config.htmlId,
            $field = $('#repeatable_widget_' + htmlId),
            $container = $('#' + htmlId + '_container'),
            $editor = $('#' + config.editorId),
            rowTemplate = mageTemplate(config.rowTemplate),
            editTemplate = mageTemplate(config.editTemplate),
            components = [],
            // the row open in the "Edit Row" modal: {data, index}
            editing = null,
            control;

        /**
         * @param {String} name
         * @param {Number|String} index
         * @param {String} field
         * @returns {jQuery} the input of a field of a table row
         */
        function rowInput(name, index, field) {
            return $('[name="parameters[' + name + '][' + index + '][' + field + ']"]');
        }

        /**
         * @returns {Array} ids of the products in the field "Add Products" fills
         */
        function productIds() {
            return $container.find('input[data-field="' + config.addProductsField + '"]').map(function () {
                return $(this).val() || null;
            }).get();
        }

        /**
         * Adds a row for each product ticked in "Add Products"
         *
         * @param {Array} products {id, sku, name, image} of each product
         */
        function addProductRows(products) {
            var field = config.addProductsField;

            products.forEach(function (product) {
                var values = {};

                values[field] = product.id;
                values[field + '_sku'] = product.sku;
                values[field + '_name'] = product.name;
                values[field + '_image'] = product.image;
                control.addItem(values);
            });
        }

        /**
         * Calls every custom field component for a row of the table or for the open modal
         */
        function callComponents(data, index, isModal, modal) {
            components.forEach(function (component) {
                component(htmlId, config.uniqId, control, config.parameterName, data, index, isModal, modal);
            });
        }

        /**
         * The "Edit Row" modal, created once: jQuery UI keeps the options of the first call, so the callbacks read the
         * row being edited from `editing`
         */
        function createModal() {
            if ($editor.data('mageModal')) {
                return;
            }
            $editor.modal({
                type: 'slide',
                responsive: true,
                innerScroll: true,
                title: $t('Edit Row'),
                modalClass: 'repeatable_widget_edit_modal',
                opened: function () {
                    callComponents(editing.data, editing.index, true, this);
                },
                closed: function () {
                    $(this).html('');
                },
                buttons: [{
                    text: $t('Save'),
                    class: 'action-default scalable action-primary add-widget',
                    click: function () {
                        if ($editor.children('form').validation('isValid')) {
                            control.updateItem(editing.index, $editor);
                            this.closeModal();
                        }
                    }
                }]
            });
        }

        control = {
            uploadImageUrl: config.uploadImageUrl,
            mediaUrl: config.mediaUrl,
            productGridUrl: config.productGridUrl,
            categoryTreeUrl: config.categoryTreeUrl,
            wysiwygConfig: config.wysiwygConfig,
            // index of the next row: never reused, a deleted row's fields are gone but other rows keep their index
            nextIndex: 0,

            /**
             * @param {Object} [values] the stored values of the row
             */
            addItem: function (values) {
                var data = $.extend({}, config.emptyRow, values || {}, {index: this.nextIndex});

                $container.append(rowTemplate({data: data}));
                callComponents(data, data.index, false, null);
                this.nextIndex++;

                return false;
            },

            /**
             * @param {jQuery} $row
             */
            editItem: function ($row) {
                var index = String($row.attr('data-id')),
                    data = {index: index, parameterName: config.parameterName};

                $row.find('input, select, textarea').each(function () {
                    var field = fieldOf($(this).attr('name'));

                    if (field) {
                        data[field] = $(this).val();
                    }
                });
                editing = {data: data, index: index};
                $editor.html(editTemplate({data: data}));
                $editor.children('form').mage('validation', {});
                $(window).trigger('mageos_row_modal_edit_' + htmlId, {modal: $editor, data: data, index: index});
                createModal();
                $editor.modal('openModal');

                return false;
            },

            /**
             * Writes the values of the "Edit Row" modal to the row of the table
             *
             * @param {String} index
             * @param {jQuery} $form
             */
            updateItem: function (index, $form) {
                var values = {parameterName: config.parameterName, index: index};

                $form.find('input, select, textarea').each(function () {
                    var field = fieldOf($(this).data('name'));

                    if (field) {
                        values[field] = $(this).val();
                    }
                });
                Object.keys(values).forEach(function (field) {
                    var $input = rowInput(config.parameterName, index, field),
                        value = values[field];

                    if (field === 'parameterName' || field === 'index') {
                        return;
                    }
                    $input.val(value);
                    if (!$input.is('textarea')) {
                        $input.attr('value', value);
                    }
                    $input.trigger({type: 'changeValue', value: value});
                });
                $(window).trigger('mageos_row_modal_update_customfields_' + htmlId, {detail: values});
            },

            /**
             * @param {jQuery} $row
             */
            deleteItem: function ($row) {
                $row.remove();

                return false;
            }
        };
        $container
            .on('click', '.action-delete', function () {
                return control.deleteItem($(this).closest('tr'));
            })
            .on('click', '.mageos-rows-edit', function () {
                return control.editItem($(this).closest('tr'));
            })
            .sortable({handle: '.order-handle', axis: 'y'});
        $field.closest('form').on('invalid-form.validate', function () {
            $field.toggleClass('validation-error', $field.find('.mage-error').length > 0);
        });

        require(config.components.map(function (component) {
            return component.component;
        }), function () {
            var loaded = arguments;

            config.components.forEach(function (component, i) {
                control[component.name] = component.fields;
                components.push(loaded[i]);
            });
            config.rows.forEach(function (row) {
                control.addItem(row);
            });
            $field.find('.col-actions-add button').not('.mageos-rows-add-products').on('click', function () {
                return control.addItem();
            });
            if (config.addProductsField) {
                $field.find('.mageos-rows-add-products').on('click', productSelection({
                    url: config.productGridUrl,
                    title: $t('Add Products'),
                    buttonLabel: $t('Add selected (%1)'),
                    existingIds: productIds,
                    apply: addProductRows
                }));
            }
        });

        return control;
    };
});
