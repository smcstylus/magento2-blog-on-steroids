/**
 * SMCstylus_Blog – a grid column shown as a coloured badge.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

/**
 * A select column whose label shows as one of Magento's grid badges, chosen
 * by the row's value in `badgeField`. The label is escaped before it goes
 * into the cell's HTML; the two columns this replaces inserted it as it was.
 */
define([
    'Magento_Ui/js/grid/columns/select',
    'underscore'
], function (Column, _) {
    'use strict';

    return Column.extend({
        defaults: {
            bodyTmpl: 'ui/grid/cells/html',
            badgeField: '',
            badges: {}
        },

        getLabel: function (record) {
            var label = _.escape(this._super(record)),
                severity = this.badges[record[this.badgeField]];

            return label !== '' && severity
                ? '<span class="grid-severity-' + severity + '"><span>' + label + '</span></span>'
                : label;
        }
    });
});
