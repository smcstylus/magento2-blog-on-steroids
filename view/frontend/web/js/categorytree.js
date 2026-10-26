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
    "use strict";

        var parentCategory = $(".smcstylus-blog-expand-tree-2");
        var childCategory  = $(".smcstylus-blog-expand-tree-3");

        parentCategory.click(function () {
            if ($(this).hasClass("smcstylus-blog-expand-tree-2")) {
                $(this).parent().find(".category-level3").slideDown("fast");
                $(this).removeClass("smcstylus-blog-expand-tree-2 ri-add-box-line")
                .addClass("smcstylus-blog-narrow-tree-2 ri-subtract-line");
            } else {
                $(this).parent().find(".category-level4").slideUp("fast");
                $(this).parent().find(".category-level3").slideUp("fast");
                $(this).removeClass("smcstylus-blog-narrow-tree-2 ri-subtract-line")
                .addClass("smcstylus-blog-expand-tree-2 ri-add-box-line");
                $(this).parent().find(".smcstylus-blog-narrow-tree-3")
                .removeClass("smcstylus-blog-narrow-tree-3 ri-subtract-line")
                .addClass("smcstylus-blog-expand-tree-3 ri-add-box-line");
            }

        });

        childCategory.click(function () {
            if ($(this).hasClass("smcstylus-blog-expand-tree-3")) {
                $(this).parent().find(".category-level4").slideDown("fast");
                $(this).removeClass("smcstylus-blog-expand-tree-3 ri-add-box-line")
                .addClass("smcstylus-blog-narrow-tree-3 ri-subtract-line");
            } else {
                $(this).parent().find(".category-level4").slideUp("fast");
                $(this).removeClass("smcstylus-blog-narrow-tree-3 ri-subtract-line")
                .addClass("smcstylus-blog-expand-tree-3 ri-add-box-line");
            }
        });
    }
);
