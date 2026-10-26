/**
 * SMCstylus_Blog – a comment's status as a grid badge.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define(['SMCstylus_Blog/js/grid/columns/badge'], function (Badge) {
    'use strict';

    return Badge.extend({
        defaults: {
            badgeField: 'status',
            badges: {'1': 'notice', '2': 'critical', '3': 'minor'}
        }
    });
});
