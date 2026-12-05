/**
 * Colour fields of a rows table (see js/rows.js): a JSColor picker per input, in the table and in the "Edit Row" modal.
 */
define(['jquery', 'jscolor'], function ($) {
    'use strict';

    /**
     * @param {HTMLElement} element
     */
    function initPicker(element) {
        var picker;

        if (element.jscolor) {
            return;
        }
        // a picker writes its colour (the stored one or the field's default) into its input
        picker = new window.JSColor(element, {
            value: $(element).attr('value') || $(element).attr('data-default') || '#FFFFFF',
            format: 'rgba',
            required: false
        });
        // the value set by the "Edit Row" modal
        $(element).on('changeValue', function (event) {
            picker.fromString(event.value);
        });
    }

    // tables whose "Edit Row" listener is registered
    var bound = {};

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        if (!bound[htmlId]) {
            bound[htmlId] = true;
            // the modal's form is rendered (before it opens, so a colour entered meanwhile is not overwritten)
            $(window).on('mageos_row_modal_edit_' + htmlId, function (event, edit) {
                $(edit.modal).find('[data-type="colorpicker"]').each(function () {
                    initPicker(this);
                });
            });
        }
        if (!isModal) {
            $('#' + htmlId + '_container tr[data-id="' + index + '"] [data-type="colorpicker"]').each(function () {
                initPicker(this);
            });
        }
    };
});
