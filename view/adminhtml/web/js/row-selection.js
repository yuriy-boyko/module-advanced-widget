/**
 * The rows of another rows table of the same form, as a slide-out, to select one row or several (js/field/linked-rows.js).
 * The list is read from the form each time the slide-out opens, so rows that are not saved yet can be selected too.
 * Several rows are given in the order they were ticked.
 */
define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/modal'
], function ($, $t) {
    'use strict';

    /**
     * @param {Object} options
     * @param {Boolean} options.single a click on a row selects it and closes the slide-out
     * @param {Function} options.title
     * @param {Function} options.choices gives the rows to choose from ({id, name})
     * @param {Function} options.selected gives the rows that are selected when the slide-out opens
     * @param {Function} options.apply called with the list of selected rows
     * @returns {Function} opens the slide-out
     */
    return function (options) {
        var $dialog = null,
            // in the order they were ticked; also the ones that don't exist any more
            selected = [];

        /**
         * Shows the number of ticked rows on the button
         */
        function updateButton() {
            $dialog.closest('.modal-slide').find('.mageos-row-selection-apply span')
                .text($t('Apply selection (%1)').replace('%1', selected.length));
        }

        /**
         * @param {Array} rows
         */
        function apply(rows) {
            options.apply(rows);
            $dialog.modal('closeModal');
        }

        /**
         * @param {Object} row
         * @returns {jQuery} a row to click, or to tick
         */
        function createChoice(row) {
            var isSelected = selected.some(function (other) {
                    return other.id === row.id;
                }),
                $choice = $('<li></li>').attr('data-id', row.id);

            if (options.single) {
                return $choice.append($('<button type="button" class="mageos-row-choice"></button>')
                    .toggleClass('mageos-row-choice-selected', isSelected)
                    .text(row.name)
                    .on('click', function () {
                        apply([row]);
                    }));
            }

            return $choice.append($('<label class="mageos-row-choice"></label>').append(
                $('<input type="checkbox">').prop('checked', isSelected).on('change', function () {
                    selected = selected.filter(function (other) {
                        return other.id !== row.id;
                    });
                    if (this.checked) {
                        selected.push(row);
                    }
                    updateButton();
                }),
                $('<span></span>').text(row.name)
            ));
        }

        /**
         * Draws the search and the rows
         */
        function showChoices() {
            var choices = options.choices(),
                $search = $('<input type="search" class="admin__control-text mageos-selection-search">')
                    .attr({placeholder: $t('Search by name'), 'aria-label': $t('Search by name')}),
                $empty = $('<p></p>').text(choices.length ? $t('No rows found.') : $t('There are no rows to select yet.')),
                $list = $('<ul class="mageos-row-choices"></ul>').append(choices.map(createChoice));

            $dialog.empty().append(choices.length ? $search : null, $empty.toggle(!choices.length), $list);
            $search.on('input', function () {
                var text = $search.val().trim().toLowerCase(),
                    found = 0;

                $list.children().each(function (i) {
                    var isFound = choices[i].name.toLowerCase().indexOf(text) !== -1;

                    $(this).toggle(isFound);
                    found += isFound ? 1 : 0;
                });
                $empty.toggle(found === 0);
            }).trigger('focus');
        }

        /**
         * Creates the slide-out once
         */
        function createDialog() {
            $dialog = $('<div class="mageos-row-selection"></div>');
            $dialog.modal({
                type: 'slide',
                // without a title now there is no header to set it in later
                title: options.title(),
                responsive: true,
                innerScroll: true,
                closed: function () {
                    $dialog.empty();
                },
                buttons: options.single ? [] : [{
                    text: '',
                    class: 'action-primary mageos-row-selection-apply',
                    click: function () {
                        apply(selected);
                    }
                }]
            });
        }

        return function () {
            if (!$dialog) {
                createDialog();
            }
            selected = options.selected();
            $dialog.modal('setTitle', options.title());
            updateButton();
            $dialog.modal('openModal');
            showChoices();
        };
    };
});
