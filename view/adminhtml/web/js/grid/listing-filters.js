/**
 * SMCstylus_Blog – Listing table with a filter row in the header.
 *
 * A row of filter inputs under the column titles, each in its own
 * column, the way the old admin grids had it.
 *
 * The inputs are the listing's existing filter components, not copies,
 * so what is typed here is the same filter the Filters panel holds and
 * both apply together.
 *
 * Range filters (dates, numbers) are left out: they are two fields and
 * do not fit one cell. They stay in the panel.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'underscore',
    'ko',
    'Magento_Ui/js/grid/listing'
], function (_, ko, Listing) {
    'use strict';

    return Listing.extend({
        defaults: {
            template: 'SMCstylus_Blog/grid/listing',
            filtersProvider: 'ns = ${ $.ns }, componentType = filters',
            modules: {
                filtersComponent: '${ $.filtersProvider }'
            }
        },

        /**
         * One entry per visible column: the filter belonging to it, or false
         * when the column has none. Keeping the array aligned with the
         * columns is what puts each input under its own title.
         *
         * @returns {Array}
         */
        getQuickFilters: function () {
            // Either of these can be a plain array or a Knockout observable
            // depending on the Magento version; unwrap so both shapes work.
            var filters = this.filtersComponent(),
                elems = filters ? ko.unwrap(filters.elems) || [] : [],
                columns = ko.unwrap(this.getVisible()) || [];

            return _.map(columns, function (column) {
                var match = _.find(elems, function (filter) {
                    return filter.index === column.index && !filter.isRange;
                });

                return match && filters.isFilterVisible(match) ? match : false;
            });
        },

        /**
         * Nothing to show when no visible column carries a filter.
         *
         * @returns {Boolean}
         */
        hasQuickFilters: function () {
            return _.some(this.getQuickFilters());
        },

        /**
         * Enter in any of the inputs runs the search.
         *
         * @returns {Object} chainable
         */
        applyFilters: function () {
            var filters = this.filtersComponent();

            if (filters) {
                filters.apply();
            }

            return this;
        }
    });
});
