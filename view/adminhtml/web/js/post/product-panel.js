/**
 * SMCstylus_Blog – Related products panel, live sync.
 *
 * One state, two views. The panel in the sidebar owns the selection;
 * the grid on the Products tab is a way of changing it. Ticking a
 * product adds it to the panel the moment it is ticked, unticking or
 * pressing the panel's remove takes it out, dragging reorders it, and
 * every change lands immediately in the form's hidden
 * selected_products_positions input - so whichever tab is open when
 * the post is saved, what the panel shows is what gets stored.
 *
 * Two facts about the grid this code depends on, both verified in the
 * rendered page rather than assumed:
 *
 *  - The grid's checkboxes carry no name attribute at all, so they
 *    never reach the POST and cannot be matched by name. They are
 *    matched by their position in the row instead.
 *
 *  - The grid reloads over AJAX on paging, searching and sorting,
 *    which replaces its DOM wholesale. The panel therefore re-marks
 *    the checkboxes and position cells after every reload, from its
 *    own list.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'mage/translate',
    'jquery/ui'
], function ($, $t) {
    'use strict';

    $.widget('smcstylus.blogPostProductPanel', {
        options: {
            gridSelector: '#post_tabs_product_section',
            listSelector: '#selected-products-list',
            inputSelector: 'input[name="selected_products_positions"]',
            countSelector: '#selected-products-count'
        },

        _create: function () {
            this.publish();
            this.initEvents();
            this.initSortable();
        },

        initEvents: function () {
            var self = this;

            // A tick in the grid. The checkboxes have no name, so the match
            // is "checkbox inside the products grid with a numeric value".
            $(document).on('change click', this.options.gridSelector + ' tbody input[type="checkbox"]', function () {
                var $checkbox = $(this),
                    id = String($checkbox.val() || '');

                if (!/^\d+$/.test(id)) {
                    return;
                }

                if ($checkbox.is(':checked')) {
                    self.addFromRow($checkbox.closest('tr'), id);
                } else {
                    self.removeFromList(id);
                }
                self.publish();
            });

            // The panel's own remove control unticks the grid too.
            $(document).on('click', this.options.listSelector + ' .remove-action', function () {
                var $item = $(this).closest('li'),
                    id = String($item.data('id'));

                $item.remove();
                self.setGridCheckbox(id, false);
                self.publish();
            });

            // A position typed into the grid reorders the panel.
            $(document).on('change', this.options.gridSelector + ' td.col-position input', function () {
                var id = self.rowId($(this).closest('tr')),
                    value = parseInt($(this).val(), 10);

                if (id && !isNaN(value)) {
                    self.moveItem(id, value);
                    self.publish();
                }
            });

            // Any grid reload (first load of the tab, paging, search, sort)
            // replaces the grid's DOM: mark it again from the panel's list.
            $(document).on('ajaxComplete', function (event, xhr, settings) {
                var url = settings && settings.url || '';

                if (url.indexOf('/products') !== -1 || url.indexOf('productsGrid') !== -1) {
                    // After the grid script has run.
                    window.setTimeout(function () {
                        self.markGridFromList();
                    }, 50);
                }
            });
        },

        initSortable: function () {
            var self = this;

            $(this.options.listSelector).sortable({
                placeholder: 'ui-sortable-placeholder',
                update: function () {
                    self.publish();
                }
            });
        },

        /**
         * The product id of a grid row, read from its checkbox.
         */
        rowId: function ($row) {
            var value = String($row.find('input[type="checkbox"]').val() || '');

            return /^\d+$/.test(value) ? value : null;
        },

        /**
         * Add a grid row's product to the panel, unless it is already there.
         */
        addFromRow: function ($row, id) {
            if ($(this.options.listSelector + ' li[data-id="' + id + '"]').length) {
                return;
            }

            var name = $row.find('td.col-name').not('.col-sku').text().trim(),
                sku = $row.find('td.col-sku').text().trim(),
                imgSrc = $row.find('td.col-thumbnail img').attr('src') || '',
                $item = $('<li>', {'class': 'selected-product-item', 'data-id': id});

            $('<img>', {'class': 'thumbnail', src: imgSrc, alt: ''}).appendTo($item);
            $('<div>', {'class': 'product-info'})
                .append($('<span>', {'class': 'product-name', text: name}))
                .append($('<span>', {'class': 'product-sku', text: $t('SKU: ') + sku}))
                .appendTo($item);
            $('<span>', {'class': 'remove-action', title: $t('Remove'), html: '&times;'}).appendTo($item);

            $(this.options.listSelector).append($item);
        },

        removeFromList: function (id) {
            $(this.options.listSelector + ' li[data-id="' + id + '"]').remove();
        },

        /**
         * Move a panel item so it sits at the given 1-based position.
         */
        moveItem: function (id, position) {
            var $list = $(this.options.listSelector),
                $item = $list.find('li[data-id="' + id + '"]');

            if (!$item.length) {
                return;
            }

            var $others = $list.find('li').not($item),
                index = Math.max(0, Math.min(position - 1, $others.length));

            if (index >= $others.length) {
                $list.append($item);
            } else {
                $item.insertBefore($others.eq(index));
            }
        },

        /**
         * Tick or untick a product's checkbox in the grid, when its row is
         * on the current page.
         */
        setGridCheckbox: function (id, checked) {
            $(this.options.gridSelector + ' tbody input[type="checkbox"]').each(function () {
                if (String($(this).val()) === id) {
                    $(this).prop('checked', checked);
                }
            });
        },

        /**
         * After a grid reload: tick every row that is in the panel, untick
         * the rest, and show the panel's order in the position column.
         */
        markGridFromList: function () {
            var self = this,
                positions = this.readPositions();

            $(this.options.gridSelector + ' tbody tr').each(function () {
                var id = self.rowId($(this));

                if (!id) {
                    return;
                }

                $(this).find('input[type="checkbox"]').prop('checked', positions.hasOwnProperty(id));

                var $pos = $(this).find('td.col-position input');

                if ($pos.length) {
                    $pos.val(positions.hasOwnProperty(id) ? positions[id] : '');
                }
            });
        },

        /**
         * The panel's current order, as {id: 1-based position}.
         */
        readPositions: function () {
            var positions = {};

            $(this.options.listSelector + ' li').each(function (index) {
                positions[String($(this).data('id'))] = index + 1;
            });

            return positions;
        },

        /**
         * Write the panel's state everywhere it is shown: the form input
         * that Save reads, the visible counter, and the grid's position
         * cells.
         */
        publish: function () {
            var positions = this.readPositions(),
                count = Object.keys(positions).length;

            $(this.options.inputSelector).val(JSON.stringify(positions));
            $(this.options.countSelector).text(String(count));

            var self = this;

            $(this.options.gridSelector + ' tbody tr').each(function () {
                var id = self.rowId($(this)),
                    $pos = $(this).find('td.col-position input');

                if (id && $pos.length) {
                    $pos.val(positions.hasOwnProperty(id) ? positions[id] : '');
                }
            });
        }
    });

    return $.smcstylus.blogPostProductPanel;
});
