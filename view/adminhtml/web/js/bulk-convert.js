/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define(['jquery'], function ($) {
    'use strict';

    return function (config, element) {
        var $names = $(element),
            $separator = $(config.separator),
            $buttons = $names.closest('form').find('[data-bulk-case]'),
            originalText = null;

        $names.off('input.smcblogBulkConvert').on('input.smcblogBulkConvert', function () {
            originalText = $names.val();
        });

        $buttons.off('click.smcblogBulkConvert').on('click.smcblogBulkConvert', function () {
            var separator = $separator.val() === 'newline' ? '\n' : ',',
                joiner = separator === ',' ? ', ' : '\n',
                mode = $(this).data('bulk-case'),
                source;

            if (originalText === null) {
                originalText = $names.val();
            }

            if (mode === 'original') {
                $names.val(originalText).trigger('change');
                return;
            }

            source = originalText;

            $names.val(source.split(separator === '\n' ? /\r?\n/ : ',').map(function (entry) {
                entry = entry.trim();
                if (mode === 'upper') {
                    return entry.toLocaleUpperCase();
                }
                if (mode === 'lower') {
                    return entry.toLocaleLowerCase();
                }
                if (mode === 'title') {
                    return entry.replace(/\S+/g, function (word) {
                        return word.charAt(0).toLocaleUpperCase() + word.slice(1).toLocaleLowerCase();
                    });
                }

                return entry.replace(/\S/, function (letter) {
                    return letter.toLocaleUpperCase();
                });
            }).join(joiner)).trigger('change');
        });
    };
});
