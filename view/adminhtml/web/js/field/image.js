/**
 * Image fields of a rows table (see js/rows.js): an "Upload" button opening the media gallery, and a preview of the
 * chosen image, in the table and in the "Edit Row" modal.
 */
define(['jquery'], function ($) {
    'use strict';

    // the rows control of each rows table, for the window listener (registered once per table)
    var controls = {};

    /**
     * The path to store and the URL to show for a value the media gallery wrote into the input
     *
     * @param {String} value
     * @param {String} mediaUrl
     * @returns {{path: String, url: String}}
     */
    function readImage(value, mediaUrl) {
        var path = value,
            directive,
            match;

        if (path.indexOf(mediaUrl) === -1 && /\/___directive\//.test(path)) {
            // a {{media url="..."}} directive in the URL of the image controller, base64 as Magento url-encodes it
            // (Magento\Framework\Url\Encoder: "-", "_" and "~" for "+", "/" and "="; "," in older versions)
            directive = path.split('/___directive/')[1].split('/')[0];
            try {
                match = /url="?([^"\s}]+)"?/.exec(window.atob(
                    directive.replace(/-/g, '+').replace(/_/g, '/').replace(/[~,]/g, '=')
                ));
            } catch (e) {
                match = null;
            }
            if (match) {
                path = match[1];
            }
        }

        return {
            path: path,
            url: path.indexOf(mediaUrl) === -1 && path.indexOf('/media/') === -1 ? mediaUrl + path : path
        };
    }

    /**
     * @param {jQuery} $input
     * @param {String} url
     */
    function showPreview($input, url) {
        var $preview = $input.nextAll('.file-uploader-preview');

        $preview.find('a').first().attr('href', url);
        $preview.find('img').first().attr('src', url);
        $preview.toggle(url !== '');
    }

    /**
     * @param {jQuery} $input
     * @param {Object} control
     */
    function bindInput($input, control) {
        var $button = $input.prev();

        if (!$button.hasClass('click-handler')) {
            $button.addClass('click-handler').on('click', function () {
                window.MediabrowserUtility.openDialog(control.uploadImageUrl.replace('__target_element_id__', $input.attr('id')));
            });
        }
        $input.on('change', function () {
            var image;

            if ($input.val()) {
                image = readImage($input.val(), control.mediaUrl);
                $input.val(image.path);
                showPreview($input, image.url);
            }
        });
        $input.nextAll('.file-uploader-preview').find('button.action-remove').first().on('click', function () {
            $input.val('');
            showPreview($input, '');
        });
        $input.trigger('change');
    }

    return function (htmlId, id, control, parameterName, data, index, isModal) {
        controls[htmlId] = control;
        if (!controls[htmlId + ':bound']) {
            controls[htmlId + ':bound'] = true;
            // the "Edit Row" modal was saved: show the row's new images
            $(window).on('mageos_row_modal_update_customfields_' + htmlId, function (event, values) {
                var detail = values.detail;

                (controls[htmlId].imageFields || []).forEach(function (name) {
                    var $input = $('[name="parameters[' + detail.parameterName + '][' + detail.index + '][' + name + ']"]');

                    if (detail[name] !== undefined && $input.length) {
                        $input.val(detail[name]);
                        showPreview($input, detail[name] ? readImage(detail[name], controls[htmlId].mediaUrl).url : '');
                    }
                });
            });
        }
        (control.imageFields || []).forEach(function (name) {
            var $input = $('#' + (isModal ? 'edit_image_' : 'image_') + htmlId + '_' + name + '_' + index);

            if ($input.length) {
                bindInput($input, control);
            }
        });
    };
});
