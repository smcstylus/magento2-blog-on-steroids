/**
 * SMCstylus_Blog – the category form, kept in step with the tree.
 *
 * When a category is dragged to another place in the tree, the form beside
 * it asks the server for the category's new path. The answer was read with
 * jqXHR.success(), which jQuery 3 no longer has, so the form kept the old
 * path; the Save controller now ignores the form's path in any case.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'mage/backend/form',
    'jquery/ui',
    'prototype'
], function ($) {
    'use strict';

    $.widget('mage.categoryForm', $.mage.form, {
        options: {
            categoryIdSelector: 'input[name="category[category_id]"]',
            categoryPathSelector: 'input[name="category[path]"]'
        },

        _create: function () {
            this._super();
            $('body').on('categoryMove.tree', $.proxy(this.refreshPath, this));
        },

        refreshPath: function () {
            var form = this.element,
                options = this.options;

            if (!form.find(options.categoryIdSelector).prop('value')) {
                return false;
            }

            $.ajax({
                type: 'POST',
                url: options.refreshUrl,
                dataType: 'json',
                data: {form_key: window.FORM_KEY}
            }).done(function (response) {
                if (response.error) {
                    alert(response.message);
                } else if (String(form.find(options.categoryIdSelector).prop('value')) === String(response.id)) {
                    form.find(options.categoryPathSelector).prop('value', response.path);
                }
            });
        }
    });

    return $.mage.categoryForm;
});
