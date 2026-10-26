/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery'
], function ($) {
    'use strict';

    /**
     * Counts one view of the current post. The post page is full-page cached,
     * so the view is recorded by this POST (never cached) instead of the render.
     */
    return function () {
        var match = document.cookie.match(/(?:^|; )form_key=([^;]+)/);

        $.post(window.location.href.split('#')[0], {
            track: 1,
            form_key: match ? decodeURIComponent(match[1]) : ''
        });
    };
});
