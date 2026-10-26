/**
 * SMCstylus_Blog – "Did you find it helpful?" under a post.
 *
 * A reader votes a post helpful or not, changes their mind, or takes the
 * vote back. A customer's vote is the server's to remember; a guest's is
 * kept in the `smcstylus_blog_post_data` cookie, by post, with the id the
 * server gave it.
 *
 * The script looked for `#smcstylus-blog-review` and `.smcstylus-blog-like`
 * while the page has `#smcstylus_blog-review` and `.smcstylus_blog-like`, so
 * no button was ever wired; and it scrolled the page to the top after each
 * vote.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

define(['jquery'], function ($) {
    'use strict';

    var LIKE = '1',
        DISLIKE = '0',
        ASK = '3',
        COOKIE = 'smcstylus_blog_post_data',
        COLOURS = {
            '1': {normal: '#6AA84F', chosen: '#658259', selector: '.smcstylus_blog-like'},
            '0': {normal: '#EC3A3C', chosen: '#9a6464', selector: '.smcstylus_blog-dislike'}
        };

    function cookie(name) {
        var match = document.cookie.match('(?:^|;\\s*)' + name + '=([^;]*)');

        return match ? decodeURIComponent(match[1]) : '';
    }

    function guestVotes() {
        try {
            return JSON.parse(cookie(COOKIE)) || {};
        } catch (e) {
            return {};
        }
    }

    function keepGuestVotes(votes) {
        document.cookie = COOKIE + '=' + encodeURIComponent(JSON.stringify(votes)) + '; path=/';
    }

    $.widget('smcstylus.smcstylusBlogHelpfulRate', {
        options: {
            url: '',
            post_id: '',
            mode: ''
        },

        _create: function () {
            var self = this,
                stored;

            this.asGuest = String(this.options.mode) === '0';

            if (this.asGuest) {
                stored = guestVotes()[this.options.post_id];
                if (stored) {
                    this.show(String(stored.type));
                }
            } else {
                this.send(ASK).done(function (response) {
                    if (response.status === 0 && response.action !== null) {
                        self.show(String(response.action));
                    }
                });
            }

            $.each([LIKE, DISLIKE], function (i, action) {
                self.element.find(COLOURS[action].selector).on('click', function () {
                    self.vote(action);
                });
            });
        },

        send: function (action, likeId) {
            return $.ajax({
                url: this.options.url,
                type: 'post',
                data: {
                    post_id: this.options.post_id,
                    action: action,
                    mode: this.options.mode,
                    likeId: likeId || 0,
                    form_key: cookie('form_key')
                }
            });
        },

        vote: function (action) {
            var self = this,
                votes = guestVotes(),
                stored = this.asGuest ? votes[this.options.post_id] : null;

            this.send(action, stored ? stored.likeId : 0).done(function (response) {
                if (!response.status) {
                    return;
                }

                if (self.asGuest) {
                    if (response.postLike) {
                        votes[self.options.post_id] = {id: self.options.post_id, type: action, likeId: response.postLike};
                    } else {
                        delete votes[self.options.post_id];
                    }
                    keepGuestVotes(votes);
                }

                self.count(LIKE, response.sumLike);
                self.count(DISLIKE, response.sumDislike);
                self.show(response.postLike ? action : null);
            });
        },

        count: function (action, sum) {
            this.element.find(COLOURS[action].selector + ' .smcstylus_blog-view').text(sum ? '(' + sum + ')' : '');
        },

        /** The chosen button darker; null for none. */
        show: function (action) {
            var self = this;

            $.each(COLOURS, function (key, colour) {
                self.element.find(colour.selector).css('background-color', key === action ? colour.chosen : colour.normal);
            });
        }
    });

    return $.smcstylus.smcstylusBlogHelpfulRate;
});
