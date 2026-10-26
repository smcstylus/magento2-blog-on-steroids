/**
 * SMCstylus_Blog – the WYSIWYG editor on the storefront author forms.
 *
 * The signup form and the post popup start an editor on one textarea. Which
 * setup it gets follows the store's configured adapter: TinyMCE 4 takes its
 * own toolbar and plugin list; anything else gets the classic button rows.
 * A third branch, for a Magento version string of "2", could not be reached:
 * the blocks only ever pass "" or "4".
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'mage/adminhtml/events',
    'mage/adminhtml/wysiwyg/tiny_mce/setup'
], function ($) {
    'use strict';

    var CLASSIC_BUTTONS = {
        theme_advanced_buttons1: 'bold,italic,|,justifyleft,justifycenter,justifyright,|,' +
            'fontselect,fontsizeselect,|,forecolor,backcolor,|,link,unlink,image,|,bullist,numlist,|,code',
        theme_advanced_buttons2: null,
        theme_advanced_buttons3: null,
        theme_advanced_buttons4: null
    };

    return {
        /**
         * @param {String} elementId the textarea's id
         * @param {String} editorVersion "4" for the TinyMCE 4 adapter
         * @param {String} magentoVersion kept for the callers' signature
         * @param {String} [width]
         */
        config: function (elementId, editorVersion, magentoVersion, width) {
            var editor;

            if (editorVersion === '4') {
                editor = new wysiwygSetup(elementId, {
                    width: width || '99%',
                    height: '200px',
                    plugins: [{name: 'image'}],
                    tinymce4: {
                        toolbar: 'formatselect | bold italic underline | alignleft aligncenter alignright |' +
                            ' bullist numlist | link table charmap',
                        plugins: 'advlist autolink lists link charmap media noneditable table contextmenu paste code help table'
                    }
                });
                editor.setup('exact');

                return;
            }

            editor = new wysiwygSetup(elementId, {settings: CLASSIC_BUTTONS, tinymce: {content_css: null}});
            editor.setup('exact');
            $('#' + elementId).addClass('wysiwyg-editor').data('wysiwygEditor', editor);
        }
    };
});
