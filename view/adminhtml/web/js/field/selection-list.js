/**
 * Row fields that keep the ids of selected entities (products, category, categories): a button that opens a slide-out to
 * select them, the input with their ids in order ("12,45,7"), and the list of them to reorder (drag) or remove.
 *
 * Gives the component of a custom field type (see js/rows.js). The renderer adds what the list shows of the saved
 * entities as `<field>_items` ({id, name, detail, image}, see Repeatable::getValues()).
 */
define(['jquery', 'mage/translate', 'jquery-ui-modules/sortable'], function ($, $t) {
    'use strict';

    /**
     * @param {jQuery} $input
     * @returns {Array} ids, in order
     */
    function idsOf($input) {
        return String($input.val() || '').split(',').map(function (id) {
            return id.trim();
        }).filter(Boolean);
    }

    /**
     * @param {Object} options
     * @param {String} options.type name of the customFields item in etc/adminhtml/di.xml
     * @param {String} options.buttonLabel
     * @param {String} options.removeLabel
     * @param {String} options.notFoundLabel with %1 for the id
     * @param {Boolean} [options.single] one entity instead of several
     * @param {Function} options.createSelection called once per rows table with (control, {selected, apply}), gives the
     *     function that opens the slide-out
     * @returns {Function}
     */
    return function (options) {
        // what is shown of every entity so far, by id: a list is drawn from the ids of its input
        var known = {},
            // per rows table (its rendering id): {open: Function, $input: the input something is selected for}
            tables = {};

        /**
         * @param {String} id
         * @returns {{id: String, name: String, detail: String, image: String}}
         */
        function entityOf(id) {
            return known[id] || {id: id, name: options.notFoundLabel.replace('%1', id), detail: '', image: ''};
        }

        /**
         * Draws the list of a field from the ids of its input, with their number on the button (a long list scrolls)
         *
         * @param {jQuery} $input
         */
        function showList($input) {
            var ids = idsOf($input);

            $input.prevAll('button').first().find('span').text(
                options.buttonLabel + (ids.length && !options.single ? ' (' + ids.length + ')' : '')
            );
            if (ids.length) {
                // the message of a required field that was empty
                $input.removeClass('mage-error').siblings('.mage-error').remove();
            }
            $input.nextAll('.mageos-selection-list').empty().append(ids.map(function (id) {
                var entity = entityOf(id);

                return $('<li></li>').attr({
                    'data-id': id,
                    title: options.single ? null : $t('Drag to reorder')
                }).append(
                    entity.image ? $('<img alt="" width="30" height="30"/>').attr('src', entity.image) : null,
                    $('<span class="mageos-selection-name"></span>').text(entity.name)
                        .append($('<small></small>').text(entity.detail)),
                    $('<button type="button" class="mageos-selection-remove"></button>')
                        .attr('title', options.removeLabel)
                        .append($('<span></span>').text(options.removeLabel))
                );
            }));
        }

        /**
         * @param {jQuery} $input
         * @param {Array} ids
         */
        function setIds($input, ids) {
            $input.val(ids.join(',')).attr('value', ids.join(','));
            showList($input);
        }

        /**
         * @param {jQuery} $input
         * @param {Object} table
         */
        function bindInput($input, table) {
            var $list = $input.nextAll('.mageos-selection-list');

            showList($input);
            $input.prevAll('button').first().on('click', function () {
                table.$input = $input;
                table.open();
            });
            // the "Edit Row" modal was saved: rows.js wrote its value to the input of the row
            $input.on('changeValue', function () {
                showList($input);
            });
            $list.on('click', '.mageos-selection-remove', function () {
                var removed = $(this).closest('li').attr('data-id');

                setIds($input, idsOf($input).filter(function (id) {
                    return id !== removed;
                }));
            });
            if (!options.single) {
                $list.addClass('mageos-selection-sortable').sortable({
                    items: '> li',
                    tolerance: 'pointer',
                    update: function () {
                        setIds($input, $list.children('li').map(function () {
                            return $(this).attr('data-id');
                        }).get());
                    }
                });
            }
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
            table.open = options.createSelection(control, {
                selected: function () {
                    return idsOf(table.$input).map(entityOf);
                },
                apply: function (entities) {
                    entities.forEach(function (entity) {
                        known[entity.id] = entity;
                    });
                    setIds(table.$input, entities.map(function (entity) {
                        return entity.id;
                    }));
                }
            });
            // the form of the "Edit Row" modal is rendered
            $(window).on('mageos_row_modal_edit_' + htmlId, function (event, detail) {
                control[options.type].forEach(function (name) {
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
            (control[options.type] || []).forEach(function (name) {
                var $input = $('#' + name + '_' + htmlId + '_' + name + '_' + index);

                (data[name + '_items'] || []).forEach(function (entity) {
                    known[entity.id] = entity;
                });
                if ($input.length) {
                    bindInput($input, tableOf(htmlId, id, control));
                }
            });
        };
    };
});
