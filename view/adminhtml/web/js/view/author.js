/**
 * SMCstylus_Blog – picking the customer an author is.
 *
 * The author form's Customer field opens a grid of the customers not yet
 * linked to an author; clicking a row fills the field and its hidden id.
 * The grid is fetched when the field is clicked. The modal is made once:
 * it was made again on every click.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'mage/translate'
], function ($, modal, $t) {
    'use strict';

    $.widget('smcstylus.smcstylusBlogAuthor', {
        options: {
            url: ''
        },

        _create: function () {
            var self = this,
                holder = $('#customer-grid');

            this.element.on('click', function () {
                $.ajax({
                    method: 'POST',
                    url: self.options.url,
                    data: {form_key: window.FORM_KEY},
                    showLoader: true
                }).done(function (grid) {
                    holder.html(grid).trigger('contentUpdated');
                    if (!holder.data('mageModal')) {
                        modal({type: 'popup', responsive: true, innerScroll: true, title: $t('Select Customer'), buttons: []}, holder);
                    }
                    holder.modal('openModal');
                });
            });

            holder.on('click', '#customer-grid_table tbody tr', function () {
                var row = $(this),
                    id = row.find('input[type="radio"], input').first().val();

                if (!id) {
                    return;
                }
                $('#author_customer_id').val($.trim(id));
                $('#author_customer').val($.trim(row.find('td:nth-child(3)').text() + ' ' + row.find('td:nth-child(4)').text()));
                holder.modal('closeModal');
            });
        }
    });

    return $.smcstylus.smcstylusBlogAuthor;
});
