/**
 * SMCstylus_Blog – the post form's category picker.
 *
 * Magento's own new-category picker, told two things about the blog's tree:
 * a category made from the post form under the root (parent 0 or 1) goes at
 * the top of the list, and a category's path reads as "Parent / Child".
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'underscore',
    'Magento_Catalog/js/components/new-category'
], function (_, Category) {
    'use strict';

    /** Every node of a tree in one list, each without its children key. */
    function flatten(nodes, childrenKey, into) {
        into = into || [];

        _.compact(nodes).forEach(function (node) {
            var children = node[childrenKey];

            into.push(node);
            if (children) {
                delete node[childrenKey];
                flatten(children, childrenKey, into);
            }
        });

        return into;
    }

    return Category.extend({
        getPath: function (data) {
            return this.renderPath && data.path !== undefined ? data.path.split('.').join(' / ') : undefined;
        },

        setOption: function (option, options) {
            if (_.contains([0, 1], parseInt(option.parent, 10))) {
                (options || this.cacheOptions.tree).push(option);
                this.cacheOptions.plain = flatten(JSON.parse(JSON.stringify(this.cacheOptions.tree)), this.separator);
                this.options(this.cacheOptions.tree);
            } else {
                this._super(option, options);
            }
        }
    });
});
