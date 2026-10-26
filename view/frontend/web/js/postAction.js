/**
 * SMCstylus_Blog – saving the post form an author fills in.
 *
 * Sends the form, editor content included, and reloads the posts page when
 * the post is saved. A refusal closed the modal and said nothing; the reason
 * now shows above the form, which stays open.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'mage/translate',
    'mage/adminhtml/events',
    'mage/adminhtml/wysiwyg/tiny_mce/setup'
], function ($, $t) {
    'use strict';

    $.widget('smcstylus.smcstylusBlogPostAction', {
        _create: function () {
            $('button.smcstylus_blog-action-new').on('click', this.save.bind(this));
        },

        save: function () {
            var form = $('#smcstylus_blog_post_form');

            // The editor writes back into its textarea only when asked.
            if (window.tinyMCE && typeof window.tinyMCE.triggerSave === 'function') {
                window.tinyMCE.triggerSave();
            }
            form.find('.smcstylus-blog-save-refused').remove();

            $.ajax({
                url: form.attr('action'),
                type: 'post',
                data: new FormData(form[0]),
                cache: false,
                contentType: false,
                processData: false,
                showLoader: true
            }).done(function (result) {
                if (result.status === 1) {
                    window.location.reload();

                    return;
                }
                $('<div class="message error smcstylus-blog-save-refused"></div>')
                    .text(result.message || $t('The post could not be saved.'))
                    .prependTo(form);
            });
        }
    });

    return $.smcstylus.smcstylusBlogPostAction;
});
