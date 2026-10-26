/**
 * SMCstylus_Blog – an author's posts page: add, edit, duplicate, delete.
 *
 * The page lists the author's posts with an action strip on each, and holds
 * one hidden post form that this opens in a modal, empty or filled from the
 * post's data (passed in `postDatas`, by id).
 *
 * It looked for `.smcstylus-blog-new-post` and `#smcstylus-blog-new-post-popup`
 * while the page has `.smcstylus_blog-new-post` and
 * `#smcstylus_blog-new-post-popup`: the Add button was never wired, and Edit
 * and Duplicate opened a modal on nothing. Values from a post are set as
 * values and attributes, never pasted into markup.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'mage/translate',
    'underscore',
    'Magento_Ui/js/modal/modal',
    'uiRegistry',
    'moment',
    'SMCstylus_Blog/js/get-editor'
], function ($, $t, _, modal, registry, moment, editor) {
    'use strict';

    var PICKERS = {category_ids: 'customCategory', tag_ids: 'customTag', topic_ids: 'customTopic'};

    $.widget('smcstylus.smcstylusBlogManagePost', {
        options: {
            deleteUrl: '',
            basePubUrl: '',
            postDatas: {},
            editorVersion: '',
            magentoVersion: ''
        },

        _create: function () {
            var self = this,
                postOf = function (button) {
                    var id = $(button).closest('.post-info-action').data('postid');

                    return self.options.postDatas[id] || {};
                };

            this.popup = $('#smcstylus_blog-new-post-popup');
            this.form = this.popup.find('#smcstylus_blog_post_form');

            $('.smcstylus_blog-new-post button').on('click', function () {
                self.open($t('Add New Post'), null, false);
            });
            $('.smcstylus_blog-post-edit').on('click', function () {
                self.open($t('Edit Post'), postOf(this), false);
            });
            $('.smcstylus_blog-post-duplicate').on('click', function () {
                self.open($t('Duplicate Post'), postOf(this), true);
            });
            $('.smcstylus_blog-post-delete').on('click', function () {
                self.remove($(this).closest('.post-info-action').data('postid'));
            });
        },

        /**
         * The form in its modal: empty for a new post, filled from `post` to
         * edit it, or filled without its id to start a copy.
         */
        open: function (title, post, asCopy) {
            this.reset(post ? post.post_content : '');

            modal({type: 'popup', modalClass: 'smcstylus_blog-post-modal', title: title, responsive: true, innerScroll: true, buttons: []}, this.popup).openModal();
            this.form.trigger('contentUpdated');
            editor.config('post_content', this.options.editorVersion, this.options.magentoVersion);

            if (post) {
                this.fill(post);
            }
            if (asCopy) {
                this.form.find('#post_id').val('');
            }
        },

        reset: function (content) {
            var frame = document.getElementById('post_content_ifr');

            this.form.trigger('reset');
            this.form.find('#short_description, #post_content').val('');
            this.form.find('#post_id').val('');
            this.form.find('.smcstylus-image-link, .delete-image').remove();

            if (frame) {
                frame.contentWindow.document.open();
                frame.contentWindow.document.write(content || '');
                frame.contentWindow.document.close();
            }

            _.each(PICKERS, function (component) {
                registry.get(component, function (picker) {
                    picker.value('');
                });
            });
        },

        fill: function (post) {
            var self = this;

            _.each(post, function (value, name) {
                var field = self.form.find('[name="' + name + '"]');

                if (PICKERS[name]) {
                    registry.get(PICKERS[name], function (picker) {
                        picker.value(value);
                    });
                } else if (field.is('[type="file"]')) {
                    if (value) {
                        self.showImage(field, value);
                    }
                } else if (field.is('[type="datetime-local"]')) {
                    field.val(value ? moment(value).format('YYYY-MM-DDTHH:mm') : '');
                } else if (field.is('input, select, textarea')) {
                    field.val(value);
                }
            });
        },

        /** The post's current image beside the file field, and a box to remove it. */
        showImage: function (field, path) {
            var url = this.options.basePubUrl + 'smcstylus/blog/post/' + path,
                id = 'post_image_delete';

            $('<a class="smcstylus-image-link" target="_blank" rel="noopener"></a>').attr('href', url)
                .append($('<img class="small-image-preview v-middle" height="22" width="22" id="post_image_image"/>')
                    .attr({src: url, alt: path, title: path}))
                .prependTo(field.parent());
            $('<span class="delete-image"></span>')
                .append($('<input type="checkbox" class="checkbox" name="image[delete]" value="1" style="width: 8%"/>').attr('id', id))
                .append($('<label></label>').attr('for', id).text(' ' + $t('Delete Image')))
                .appendTo(field.parent());
        },

        remove: function (postId) {
            $.ajax({
                url: this.options.deleteUrl,
                type: 'post',
                showLoader: true,
                data: {post_id: postId, form_key: this.form.find('[name="form_key"]').val()}
            }).done(function (result) {
                if (result.status === 1) {
                    $('.post-list-item[data-post-id="' + parseInt(result.post_id, 10) + '"]').remove();
                }
            });
        }
    });

    return $.smcstylus.smcstylusBlogManagePost;
});
