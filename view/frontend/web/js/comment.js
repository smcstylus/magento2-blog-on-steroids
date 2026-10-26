/**
 * SMCstylus_Blog – the blog's own comments under a post.
 *
 * Posting a comment or a reply, liking one, opening the reply box. The page
 * passes its settings in `window.smcstylusBlogComments`.
 *
 * Everything a reader wrote reaches the page as text: the comments were
 * built as HTML strings from what the server sent, and the reply box was
 * prefilled by pasting the name it replies to into a value="..." attribute,
 * so a name holding a quote opened the attribute to anything.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

require(['jquery', 'mage/validation'], function ($) {
    'use strict';

    var settings = window.smcstylusBlogComments || {},
        loggedIn = settings.loggedIn === true,
        box = $('.default-cmt__content__cmt-block__cmt-box__cmt-input'),
        submitButton = $('.default-cmt__content__cmt-block__cmt-box__cmt-btn__btn-submit'),
        list = $('ul.default-cmt__content__cmt-content:first');

    /** A message block from the page's settings, shown under `target`; login ones fade. */
    function notice(name, target, fades) {
        // Parsed as HTML: the block's markup starts with white space, and
        // jQuery reads such a string as a selector.
        var message = $($.parseHTML($.trim(settings.messages[name] || ''))).appendTo(target);

        if (fades) {
            setTimeout(function () {
                message.fadeOut('normal', function () {
                    message.remove();
                });
            }, 3000);
        }
    }

    /**
     * Read when sending: Magento sets the form key cookie after this script
     * has started, and read once at the start it was still empty - every
     * comment was refused for an invalid form key.
     */
    function formKey() {
        return (document.cookie.match(/(?:^|;\s*)form_key=([^;]+)/) || [])[1]
            || $('input[name="form_key"]').first().val()
            || '';
    }

    function post(data) {
        return $.ajax({type: 'POST', url: window.location.href, data: $.extend({form_key: formKey()}, data)});
    }

    /** The server's reason for refusing, as text. */
    function refused(target, message) {
        $('<div class="message error"></div>').text(message).appendTo(target || list);
    }

    /** Sends a comment or a reply and shows what the server says came of it. */
    function send(text, replyTo, errorTarget) {
        return post({
            cmt_text: text,
            isReply: replyTo ? 1 : 0,
            replyId: replyTo || 0,
            guestName: $('#default-cmt__content__cmt-block__guest-box__name-input').val(),
            guestEmail: $('#default-cmt__content__cmt-block__guest-box__email-input').val()
        }).done(function (response) {
            if (response.status === 1) {
                show(response);
                $('.smcstylus-cmt-count').text(list.find('li').length);
            } else if (response.status === 3) {
                $('.default-cmt__content__cmt-block').prepend($.parseHTML($.trim(settings.messages.awaitingApproval || '')));
            } else if (response.status === 'duplicated') {
                notice('emailTaken', box.parent());
            } else if (response.status === 'error' && response.error) {
                refused(errorTarget, response.error);
            }
        });
    }

    /**
     * The server stores a comment HTML-escaped; shown with .text() as it
     * comes it would read "&lt;". Decoded first - a detached textarea only
     * parses entities - then set as text, so it reads right whether it came
     * escaped or not, and never becomes markup.
     */
    function plain(value) {
        return $('<textarea></textarea>').html(String(value)).text();
    }

    /** One comment's row, built from text only. */
    function row(comment) {
        var item = $('<li class="default-cmt__content__cmt-content__cmt-row cmt-row col-m-12" style="width: 100%"></li>'),
            body = $('<div class="cmt-row__cmt-content"></div>'),
            actions = $('<div class="interactions__btn-actions"></div>');

        item.attr({id: 'cmt-id-' + comment.cmt_id, 'data-cmt-id': comment.cmt_id})
            .addClass('cmt-row-' + comment.cmt_id + (comment.reply_cmt ? ' reply-row' : ''));
        if (comment.reply_cmt) {
            item.attr('data-reply-id', comment.reply_cmt);
        }

        $('<div class="cmt-row__cmt-username"></div>')
            .append($('<span class="cmt-row__cmt-username username"></span>').addClass('username__' + comment.cmt_id).text(plain(comment.user_cmt)))
            .appendTo(item);

        plain(comment.cmt_text).split('\n').forEach(function (line) {
            $('<p></p>').text(line).appendTo(body);
        });
        item.append(body);

        actions.append(
            $('<a class="interactions__btn-actions action btn-like smcstylus_blog-like" click="1">' +
                '<i class="ri-thumb-up-line" aria-hidden="true" style="margin-right: 3px"></i>' +
                '<span class="count-like__like-text"></span></a>').attr('data-cmt-id', comment.cmt_id),
            ' ',
            $('<a class="interactions__btn-actions action btn-reply"></a>').attr('data-cmt-id', comment.cmt_id).text(settings.labels.reply)
        );
        $('<div class="cmt-row__cmt-interactions interactions"></div>')
            .append(actions, $('<div class="interactions__cmt-createdat"></div>').append($('<span></span>').text(comment.created_at)))
            .appendTo(item);

        return item;
    }

    /** Puts a new comment at the end of the list, a reply under its comment. */
    function show(comment) {
        var item = row(comment),
            parent = comment.reply_cmt ? list.find('.default-cmt__content__cmt-content__cmt-row[data-cmt-id="' + comment.reply_cmt + '"]').first() : $(),
            replies;

        if (parent.length) {
            replies = parent.find('ul.default-cmt__content__cmt-content:first');
            if (!replies.length) {
                replies = $('<ul class="default-cmt__content__cmt-content row"></ul>').appendTo(parent);
            }
            replies.append(item);
        } else {
            list.append(item);
        }

        bind(item);
    }

    /** Like: a logged-in reader's toggle, one request at a time. */
    function like(button) {
        var count = parseInt(button.find('span').text(), 10) || 0,
            liked = button.hasClass('smcstylus_blog-liked');

        if (!loggedIn) {
            notice('loginRequired', button.closest('.default-cmt__content__cmt-content__cmt-row'), true);
            return;
        }
        if (button.attr('click') !== '1') {
            return;
        }

        count += liked ? -1 : 1;
        button.toggleClass('smcstylus_blog-liked', !liked)
            .css('color', liked ? '#333333' : settings.likedColor)
            .attr('click', '0')
            .find('span').text(count || '');

        post({cmtId: button.attr('data-cmt-id')}).done(function (response) {
            if (response.status === 'error' && response.error) {
                refused(list, response.error);
            }
        }).always(function () {
            button.attr('click', '1');
        });
    }

    /** The reply box under a comment; replies to a reply go to its comment. */
    function openReply(button) {
        var id = button.attr('data-cmt-id'),
            own = button.closest('.default-cmt__content__cmt-content__cmt-row'),
            thread = own.parents('.default-cmt__content__cmt-content__cmt-row').last(),
            replyTo = (thread.length ? thread : own).attr('data-cmt-id'),
            existing = own.children('.row__' + id),
            form,
            input;

        if (!loggedIn) {
            notice('loginRequired', own, true);
            return;
        }

        $('#cmt-row').not(existing).remove();
        if (existing.length) {
            existing.remove();
            return;
        }

        input = $('<input type="text" class="form-group__input form-control" autofocus/>')
            .attr({id: 'reply_cmt' + id, placeholder: settings.labels.replyPlaceholder})
            .val($.trim($('.username__' + id).first().text()) + ' ');
        form = $('<div id="cmt-row" class="cmt-row__reply-row row col-md-12"></div>').addClass('row__' + id)
            .append($('<div class="reply-form__form-input form-group col-xs-8 col-md-6"></div>').append(
                $('<label></label>').attr('for', 'reply_cmt' + id),
                input,
                $('.default-cmt__content__cmt-block__cmt-box__cmt-btn .default-cmt_loading').first().clone()
            ));
        own.append(form);
        input.focus();

        input.on('keypress', function (event) {
            var loading = input.siblings('.default-cmt_loading');

            if (event.keyCode !== 13 || !$.trim(input.val())) {
                return;
            }
            loading.show();
            input.prop('disabled', true);
            send(input.val(), replyTo, own).always(function () {
                form.remove();
            });
        });
    }

    function bind(scope) {
        scope.find('.btn-like').addBack('.btn-like').on('click', function () {
            like($(this));
        });
        scope.find('.btn-reply').addBack('.btn-reply').on('click', function () {
            openReply($(this));
        });
    }

    submitButton.on('click', function () {
        var text = box.val(),
            guestForm = $('#default-cmt__content__cmt-block__guest-form');

        $('.default-cmt__content__cmt-block__cmt-box').find('.messages').hide();
        if (!loggedIn && guestForm.length && !guestForm.valid()) {
            return;
        }
        if (!$.trim(text)) {
            notice('writeSomething', box.parent());
            return;
        }

        $('.default-cmt_loading').show();
        submitButton.prop('disabled', true);
        send(text, 0).always(function () {
            box.val('');
            $('.default-cmt_loading').hide();
            submitButton.prop('disabled', false);
        });
    });

    bind(list);
    list.find('li.default-cmt__content__cmt-content__cmt-row:first').css('border-top', 'none');
    $('.default-cmt__cmt-login__btn-login').on('click', function () {
        var socialPopup = $('[href$="social-login-popup"]');

        if (socialPopup.length) {
            socialPopup.first().trigger('click');
        } else {
            window.location.href = settings.loginUrl;
        }
    });
});
