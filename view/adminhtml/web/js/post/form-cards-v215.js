/**
 * SMCstylus_Blog – Post form card layout and publish actions.
 *
 * Lays the post form out as cards: the writing fields flow in the
 * centre column, and the Publish, Featured Image, Discussion and
 * Design fieldsets move into a right-hand column. Only DOM nodes are
 * moved - fields, bindings and validation stay exactly what the form
 * rendered.
 *
 * The editor's fieldset is deliberately never moved: relocating an
 * initialised TinyMCE breaks its iframe.
 *
 * Also wires the Publish card's buttons:
 *  - Save Draft: sets the status to Pending, then saves.
 *  - Publish: a plain save; the status stays what the dropdown says.
 *  - Preview: asks the server for the storefront address of the post
 *    on the store picked in Store Views, and opens it in a new tab.
 *  - Move to Bin: confirmation, then the bin controller.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'mage/translate'
], function ($, $t) {
    'use strict';

    // The form prefixes every element id with "post_".
    var CARD_SELECTOR = '.smc-form-grid > fieldset.smc-card, ' +
            '#smc-form-side > fieldset.smc-card',
        SIDE_FIELDSETS = [
            'post_publish_fieldset',
            'post_image_fieldset',
            'post_discussion_fieldset',
            'post_design_fieldset'
        ];

    /**
     * Move the sidebar fieldsets into a wrapper so CSS can lay the form
     * out as two columns. They stay inside the form, so submitting is
     * unaffected.
     */
    function buildColumns() {
        var first = document.getElementById('post_publish_fieldset'),
            container,
            panel,
            side;

        if (!first) {
            return;
        }

        container = first.parentNode;
        panel = container.closest('.ui-tabs-panel');
        container.classList.add('smc-form-grid');
        if (panel) {
            panel.classList.add('smc-post-panel');
        }

        if (document.getElementById('smc-form-side')) {
            return;
        }

        side = document.createElement('div');

        side.id = 'smc-form-side';
        container.appendChild(side);

        SIDE_FIELDSETS.forEach(function (id) {
            var fieldset = document.getElementById(id);

            if (fieldset) {
                side.appendChild(fieldset);
            }
        });
    }

    /**
     * The legacy Store Views renderer adds a link to the retired Magento
     * user guide. It is unrelated to this form and was removed from the
     * approved layout.
     */
    function removeLegacyScopeHelp() {
        $('.smc-form-grid .admin__field-tooltip.tooltip').filter(function () {
            return $(this).find(
                'a[href*="docs.magento.com/user-guide/configuration/scope.html"]'
            ).length > 0;
        }).remove();
    }

    /**
     * Give every card the same two-part DOM: its legend is the fixed header,
     * while every other node (fields, messages and footer actions) lives in
     * one collapsible content wrapper.
     */
    function wrapCardContent() {
        $(CARD_SELECTOR).each(function () {
            var card = this,
                legend = $(card).children('legend, .admin__legend').get(0),
                nodes,
                content;

            if (!legend || $(card).children('.smc-card-content').length) {
                return;
            }

            nodes = Array.prototype.slice.call(card.childNodes).filter(function (node) {
                return node !== legend;
            });
            content = document.createElement('div');
            content.className = 'smc-card-content';
            legend.insertAdjacentElement('afterend', content);
            nodes.forEach(function (node) {
                content.appendChild(node);
            });
        });
    }

    /**
     * A chevron on every card legend; clicking folds the card.
     */
    function initCollapse() {
        $(CARD_SELECTOR).each(function () {
            var $card = $(this),
                $legend = $card.children('legend, .admin__legend').first(),
                $toggle;

            if (!$legend.length || $legend.find('.smc-card-toggle').length) {
                return;
            }

            function setCollapsed(collapsed) {
                $card.toggleClass('smc-card--closed', collapsed);
                $toggle
                    .attr('aria-expanded', collapsed ? 'false' : 'true')
                    .attr('aria-label', collapsed ? $t('Expand section') : $t('Collapse section'));
            }

            $toggle = $('<button>', {
                type: 'button',
                'class': 'smc-card-toggle',
                'aria-expanded': 'true',
                'aria-label': $t('Collapse section')
            }).appendTo($legend);

            $toggle.on('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                setCollapsed(!$card.hasClass('smc-card--closed'));
            });

            $legend.on('click.smcCard', function (event) {
                if ($(event.target).closest('.smc-card-toggle').length) {
                    return;
                }
                setCollapsed(!$card.hasClass('smc-card--closed'));
            });
        });
    }

    /**
     * The store the Preview should open: the single store view picked in
     * the Store Views box, or 0 when the choice is empty, several, or
     * All Store Views - the server then falls back to the default view.
     */
    function pickedStore() {
        var values = $('#post_store_ids').val() || [];

        values = $.map(values, Number).filter(function (id) {
            return id > 0;
        });

        return values.length === 1 ? values[0] : 0;
    }

    function initActions() {
        $('#smc-save-draft').on('click', function () {
            $('#post_enabled').val('0');
            $('#edit_form').trigger('save');
        });

        $('#smc-publish').on('click', function () {
            $('#edit_form').trigger('save');
        });

        $('#smc-preview-post').on('click', function () {
            var url = $(this).data('url');

            $.getJSON(url, {store: pickedStore()}).done(function (response) {
                if (!response.success) {
                    alert(response.message || $t('Could not build the preview URL.'));

                    return;
                }
                if (response.message) {
                    alert(response.message);
                }
                window.open(response.url, '_blank', 'noopener');
            });
        });

        $('#smc-move-to-bin').on('click', function (event) {
            event.preventDefault();
            var url = $(this).data('url');

            if (window.confirm($t('Move this post to the bin? It can be restored from the Bin page.'))) {
                window.location.href = url;
            }
        });
    }

    /**
     * Present the existing Magento image element as the compact drop zone
     * from the mockup. The proxy actions always operate the real file input
     * and delete checkbox, so the upload/save contract is unchanged.
     */
    function initFeaturedImage() {
        var $input = $('#post_image'),
            $field = $input.closest('.admin__field'),
            $control = $input.closest('.admin__field-control, .control').first();

        if (!$input.length || !$control.length || $control.hasClass('smc-image-control')) {
            return;
        }

        var $previewLink = $control.find('a[previewlinkid]').first()
                .addClass('smc-image-existing-preview')
                .detach(),
            $delete = $('#post_image_delete'),
            $note = $field.find('.admin__field-note').first(),
            noteText = $.trim($note.text()) || $t('The appropriate size is 265px * 250px.'),
            existing = $previewLink.length > 0,
            mediaTargetId = 'smc_featured_image_media',
            $mediaTarget = $('<input>', {
                type: 'hidden',
                id: mediaTargetId,
                name: 'post[image][selected]',
                'data-force-static-path': '1'
            }),
            $ui = $('<div>', {'class': 'smc-image-ui'}),
            $stage = $('<div>', {'class': 'smc-image-stage'}),
            $placeholder = $('<button>', {
                type: 'button',
                'class': 'smc-image-placeholder',
                'aria-label': $t('Choose featured image')
            }).append($('<span>', {'class': 'smc-image-note', text: noteText})),
            $localPreview = $('<img>', {
                'class': 'smc-image-local-preview',
                alt: ''
            }).hide(),
            $actions = $('<div>', {'class': 'smc-image-actions'}),
            $add = $('<button>', {
                type: 'button',
                'class': 'smc-image-add',
                'aria-label': $t('Choose featured image')
            }).append($('<span>', {
                'class': 'smc-visually-hidden',
                text: $t('Choose featured image')
            })),
            $remove = $('<button>', {
                type: 'button',
                'class': 'smc-image-remove',
                'aria-label': $t('Remove featured image')
            }).append($('<span>', {
                'class': 'smc-visually-hidden',
                text: $t('Remove featured image')
            }));

        function mediaPath(value) {
            var match = String(value || '').match(/^\{\{media\s+url=(['"])(.*?)\1\}\}$/i),
                path = match ? match[2] : String(value || '');

            if (/^https?:\/\//i.test(path)) {
                path = new window.URL(path).pathname.replace(/^.*\/media\//, '');
            }

            return path.replace(/^\/?(?:pub\/)?media\//, '').replace(/^\//, '');
        }

        function mediaUrl(value) {
            var path = mediaPath(value);

            if (!path) {
                return '';
            }

            return window.location.origin + '/media/' + path.split('/').map(encodeURIComponent).join('/');
        }

        function openMediaBrowser() {
            var utility = window.MediabrowserUtility,
                $editorImageButton = $('#buttonspost_post_content .action-add-image').first(),
                originalOpen;

            if (!utility || typeof utility.openDialog !== 'function' || !$editorImageButton.length) {
                $input.get(0).click();

                return;
            }

            originalOpen = utility.openDialog;
            utility.openDialog = function (url, width, height, title, options) {
                options = $.extend({}, options || {}, {targetElementId: mediaTargetId});

                return originalOpen.call(utility, url, width, height, title, options);
            };

            try {
                $editorImageButton.get(0).click();
            } finally {
                utility.openDialog = originalOpen;
            }
        }

        function show(state) {
            $previewLink.toggle(state === 'existing');
            $localPreview.toggle(state === 'selected');
            $placeholder.toggle(state === 'empty');
            $remove.prop('disabled', state === 'empty');
            $ui.attr('data-state', state);
        }

        // Magento's media browser asks for this exact jQuery data key (with
        // underscores) before deciding whether to return a public media path.
        $mediaTarget.data('force_static_path', true);

        $note.remove();
        $stage.append($previewLink, $localPreview, $placeholder);
        $actions.append($add, $remove);
        $ui.append($stage, $actions);
        $control.addClass('smc-image-control').append($mediaTarget, $ui);

        $add.add($placeholder).on('click', openMediaBrowser);

        $mediaTarget.on('change.smcFeaturedImage', function () {
            var value = $(this).val(),
                previewUrl = mediaUrl(value),
                path = mediaPath(value);

            if (!previewUrl || !path) {
                return;
            }

            $input.val('');
            $delete.prop('checked', false).trigger('change');
            $localPreview.attr({src: previewUrl, alt: path.split('/').pop()});
            show('selected');
        });

        $input.on('change.smcFeaturedImage', function () {
            var input = this,
                file = input.files && input.files[0],
                reader;

            if (!file) {
                show(existing && !$delete.prop('checked') ? 'existing' : 'empty');

                return;
            }

            $mediaTarget.val('');
            $delete.prop('checked', false).trigger('change');
            reader = new window.FileReader();
            reader.onload = function (event) {
                if (input.files && input.files[0] === file) {
                    $localPreview.attr({src: event.target.result, alt: file.name});
                    show('selected');
                }
            };
            reader.readAsDataURL(file);
        });

        $remove.on('click', function () {
            if (!window.confirm($t('Remove the featured image?'))) {
                return;
            }
            $input.val('');
            $mediaTarget.val('');
            if ($delete.length) {
                $delete.prop('checked', true).trigger('change');
            }
            $localPreview.removeAttr('src').attr('alt', '');
            show('empty');
            $input.trigger('change');
        });

        show(existing && !$delete.prop('checked') ? 'existing' : 'empty');
    }

    /**
     * Keep the backend's Yes/No selects as the submitted controls while
     * exposing the checkbox treatment used by the approved layout.
     */
    function initDiscussion() {
        var enhanced = false,
            $fieldset = $('#post_discussion_fieldset');

        $fieldset.find('select').each(function () {
            var $select = $(this),
                $field = $select.closest('.admin__field'),
                $control = $select.closest('.admin__field-control, .control').first(),
                $sourceLabel = $field.children('.admin__field-label, .label').first(),
                label = $.trim($sourceLabel.text()),
                toggleId = this.id + '_visual',
                $checkbox = $('<input>', {
                    type: 'checkbox',
                    id: toggleId,
                    'aria-controls': this.id
                }).prop('checked', String($select.val()) === '1'),
                $toggle = $('<label>', {
                    'class': 'smc-discussion-toggle',
                    'for': toggleId
                }).append($checkbox, $('<span>', {text: label}));

            if ($field.hasClass('smc-discussion-enhanced') || !$control.length) {
                return;
            }

            $checkbox.on('change', function () {
                $select.val(this.checked ? '1' : '0').trigger('change');
            });
            $select.on('change.smcDiscussion', function () {
                $checkbox.prop('checked', String($select.val()) === '1');
            });

            $control.append($toggle);
            $field.addClass('smc-discussion-enhanced');
            enhanced = true;
        });

        if (enhanced) {
            $fieldset.addClass('smc-discussion-ready');
        }
    }

    return function () {
        buildColumns();
        removeLegacyScopeHelp();
        wrapCardContent();
        initCollapse();
        initActions();
        initFeaturedImage();
        initDiscussion();
    };
});
