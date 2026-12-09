/**
 * SMCstylus_Blog – the category page's Save button.
 *
 * Remembers which tab is open, so the page comes back on it, and submits the
 * category form.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define(['jquery'], function ($) {
    'use strict';

    return function (config, element) {
        $(element).on('click', function () {
            var activeTab = document.getElementById('active_tab_id'),
                tabs = activeTab && activeTab.tabsJsObject;

            if (tabs && tabs.tabs('activeAnchor')) {
                activeTab.value = tabs.tabs('activeAnchor').prop('id');
            }

            $('#category_edit_form').trigger('submit');
        });
    };
});
