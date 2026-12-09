/**
 * SMCstylus_Blog – enabled / disabled as a grid badge.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define(['SMCstylus_Blog/js/grid/columns/badge'], function (Badge) {
    'use strict';

    return Badge.extend({
        defaults: {
            badgeField: 'enabled',
            badges: {'1': 'notice', '0': 'critical', '2': 'critical'}
        }
    });
});
