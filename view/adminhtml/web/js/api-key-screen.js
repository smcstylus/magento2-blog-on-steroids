/**
 * SMCstylus_Blog – REST API key screen.
 *
 * Two modals. One asks before anything is replaced, because replacing a key
 * cannot be undone and the old one stops working the moment it happens. The
 * other shows the new key, once: it is stored only as a digest, so there is
 * nothing to show a second time, and its OK button stays shut until the
 * administrator has said they kept it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define([
    'jquery',
    'Magento_Ui/js/modal/modal'
], function ($, modal) {
    'use strict';

    return function (config) {
        var $screen = $('#smc-apikey-screen'),
            $confirm = $('#smc-apikey-confirm'),
            $reveal = $('#smc-apikey-reveal'),
            proceed = null;

        /** Asks, and runs the given action only if the answer is yes. */
        function ask(title, text, onYes) {
            proceed = onYes;

            $('#smc-apikey-confirm-text').text(text);
            $confirm.modal('setTitle', title);
            $confirm.modal('openModal');
        }

        $confirm.modal({
            type: 'popup',
            modalClass: 'smc-apikey-modal-window',
            title: config.generateTitle,
            buttons: [
                {
                    text: config.cancelText,
                    class: 'action-secondary',
                    click: function () {
                        proceed = null;
                        this.closeModal();
                    }
                },
                {
                    text: config.okText,
                    class: 'action-primary',
                    click: function () {
                        var run = proceed;

                        proceed = null;
                        this.closeModal();

                        if (run) {
                            run();
                        }
                    }
                }
            ]
        });

        // Generating.
        $screen.on('submit', '#smc-apikey-form', function (event) {
            var form = this;

            if (!form.checkValidity || form.checkValidity()) {
                event.preventDefault();
                ask(config.generateTitle, config.generateText, function () {
                    form.submit();
                });
            }
        });

        // Replacing one that exists.
        $screen.on('submit', '.smc-apikey-rotate', function (event) {
            var form = this,
                name = $(form).find('[data-smc-rotate-name]').attr('data-smc-rotate-name') || '';

            event.preventDefault();
            ask(config.rotateTitle, config.rotateText.replace('%1', name), function () {
                form.submit();
            });
        });

        // Revoking and removing. They post rather than follow a link, so that
        // the form key goes with them and a stray url cannot do this to an
        // administrator who merely visits it.
        $screen.on('click', '[data-smc-confirm]', function (event) {
            var form = $(this).closest('form')[0],
                text = $(this).attr('data-smc-confirm');

            event.preventDefault();
            ask(config.revokeTitle, text, function () {
                form.submit();
            });
        });

        // An exact date is only asked for when an exact date was chosen.
        $screen.on('change', '#smc-apikey-expires-in', function () {
            $('#smc-apikey-expires-on-row').toggle($(this).val() === 'custom');
        }).find('#smc-apikey-expires-in').trigger('change');

        // ------------------------------------------------------- the new key
        if (!config.hasFreshKey || !$reveal.length) {
            return;
        }

        /** Copies the key, or selects it when the clipboard is refused. */
        function copyKey() {
            var key = $('#smc-apikey-fresh-value').text().trim(),
                $feedback = $('#smc-apikey-copied');

            function selectInstead() {
                var node = document.getElementById('smc-apikey-fresh-value'),
                    range = document.createRange(),
                    selection = window.getSelection();

                range.selectNodeContents(node);
                selection.removeAllRanges();
                selection.addRange(range);

                $feedback.text(config.selectText).show();
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(key).then(function () {
                    $feedback.text(config.copiedText).show();
                }, selectInstead);

                return;
            }

            selectInstead();
        }

        $reveal.modal({
            type: 'popup',
            modalClass: 'smc-apikey-modal-window',
            title: config.revealTitle,
            // There is nowhere to see it again, so it does not close by accident.
            clickableOverlay: false,
            buttons: [
                {
                    text: config.doneText,
                    class: 'action-primary smc-apikey-done',
                    click: function () {
                        if ($('#smc-apikey-acknowledged').is(':checked')) {
                            this.closeModal();
                        }
                    }
                }
            ]
        });

        $reveal.on('click', '#smc-apikey-copy', copyKey);

        // Nothing dismisses it until the box is ticked.
        $reveal.on('change', '#smc-apikey-acknowledged', function () {
            $('.smc-apikey-done').prop('disabled', !this.checked);
        });

        $reveal.modal('openModal');
        $('.smc-apikey-done').prop('disabled', true);
    };
});
