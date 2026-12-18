/**
 * Select fields of a rows table (see js/rows.js): selects the stored option, in the table and in the "Edit Row" modal.
 */
define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    // the rows control of each rows table, for the window listener (registered once per table)
    var controls = {};

    /**
     * @param {String} prefix id prefix of the selects: "select_" (table) or "edit_select_" (modal)
     * @param {String} htmlId
     * @param {Object} data the row's values
     * @param {String|Number} index
     */
    function selectValues(prefix, htmlId, data, index) {
        (controls[htmlId].selectFields || []).forEach(function (name) {
            var $select = $('#' + prefix + htmlId + '_' + name + '_' + index),
                value = String(data[name] === undefined || data[name] === null ? '' : data[name]);

            if (value === '') {
                return;
            }
            if ($select.length && !$select.find('option').filter(function () {
                return this.value === value;
            }).length) {
                // an option that was deleted (of an attribute, for example) is kept until another one is selected
                $select.append($('<option></option>').val(value).text($t('Option "%1" not found').replace('%1', value)));
            }
            $select.val(value);
        });
    }

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        controls[htmlId] = control;
        if (!controls[htmlId + ':bound']) {
            controls[htmlId + ':bound'] = true;
            // the modal's form is rendered (before it opens, so a value chosen meanwhile is not overwritten)
            $(window).on('mageos_row_modal_edit_' + htmlId, function (event, edit) {
                selectValues('edit_select_', htmlId, edit.data, edit.index);
            });
        }
        if (!isModal) {
            selectValues('select_', htmlId, data, index);
        }
    };
});
