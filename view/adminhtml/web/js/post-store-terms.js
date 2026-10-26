/**
 * SMCstylus_Blog – Term pickers that follow the store view.
 *
 * On the post form, picking a store view narrows the category, topic
 * and tag pickers to the terms that belong to it, without saving
 * anything. Terms assigned to All Store Views stay in the list, since
 * they belong to every store.
 *
 * When the store is ambiguous - nothing picked, several picked, or All
 * Store Views - every term is listed with its own store views after
 * the name, so two terms with the same name stay apart.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'underscore',
    'uiRegistry'
], function ($, _, registry) {
    'use strict';

    /**
     * Keep a node when it belongs to the chosen store, to All Store Views,
     * or when one of its children does. Dropping a parent would hide
     * children that do belong.
     *
     * @param {Array} nodes
     * @param {Number|null} storeId null means "do not narrow"
     * @returns {Array}
     */
    function prune(nodes, storeId) {
        return _.compact(_.map(nodes, function (node) {
            var copy = _.omit(node, 'optgroup'),
                children = node.optgroup ? prune(node.optgroup, storeId) : [],
                stores = node.stores || [],
                mine = storeId === null ||
                    !stores.length ||
                    _.contains(stores, 0) ||
                    _.contains(stores, storeId);

            if (children.length) {
                copy.optgroup = children;
            }

            if (!mine && !children.length) {
                return null;
            }

            // A node kept only to reach its children cannot be picked itself.
            if (!mine) {
                copy.is_active = 0;
            }

            return copy;
        }));
    }

    /**
     * Name on its own, or name followed by its store views.
     *
     * @param {Array} nodes
     * @param {Boolean} withStores
     * @returns {Array}
     */
    function relabel(nodes, withStores) {
        return _.map(nodes, function (node) {
            var copy = _.clone(node);

            if (withStores && node.label_store) {
                copy.label = node.label_store;
            }

            if (node.optgroup) {
                copy.optgroup = relabel(node.optgroup, withStores);
            }

            return copy;
        });
    }

    /**
     * The flat copy the picker searches through, mirroring what the
     * component itself does when a new option is added.
     *
     * @param {Array} nodes
     * @param {String} separator
     * @param {Array} [into]
     * @returns {Array}
     */
    function flatten(nodes, separator, into) {
        into = into || [];

        _.each(nodes, function (node) {
            var copy = _.omit(node, separator);

            into.push(copy);

            if (node[separator]) {
                flatten(node[separator], separator, into);
            }
        });

        return into;
    }

    return function (config) {
        var $store = $(config.storeSelector),
            pickers = [],
            applying = false;

        if (!$store.length) {
            return;
        }

        _.each(config.components, function (index) {
            registry.get('index = ' + index, function (component) {
                pickers.push({
                    component: component,
                    // The full list as the server rendered it, kept aside so
                    // narrowing is always done from the complete set rather
                    // than from an already narrowed one.
                    all: JSON.parse(JSON.stringify(component.cacheOptions.tree || component.options()))
                });

                // A picker finishes setting itself up after this runs, and it
                // does that by replacing its own list. Narrowing once on load
                // would be undone by whichever of the two lands last, so the
                // list is narrowed again whenever anything else replaces it.
                // Creating a term through the New Tag dialog goes the same way.
                component.options.subscribe(function () {
                    if (!applying) {
                        apply();
                    }
                });

                apply();
            });
        });

        /**
         * One store picked means narrow to it; anything else means show
         * everything, with the store views spelled out.
         */
        function apply() {
            var selected = _.map($store.val() || [], Number),
                single = selected.length === 1 && selected[0] !== 0,
                storeId = single ? selected[0] : null;

            applying = true;

            _.each(pickers, function (picker) {
                var component = picker.component,
                    separator = component.separator || 'optgroup',
                    list = relabel(prune(picker.all, storeId), !single);

                // The component keeps three views of its list: the tree it
                // renders, the flat copy it searches, and the results of the
                // last search. All three have to move together.
                component.cacheOptions.tree = list;
                component.cacheOptions.plain = flatten(JSON.parse(JSON.stringify(list)), separator);
                component.cacheOptions.lastOptions = null;
                component.options(list);
            });

            applying = false;
        }

        $store.on('change', apply);
    };
});
