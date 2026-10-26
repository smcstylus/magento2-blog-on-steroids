<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_Blog';
    }


    public function getIconClass(): string
    {
        return 'ri-article-line';
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smcblog']);
    }

    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smcstylus_blog/help/index');
    }

    public function getCapabilityGroups(): array
    {
        return [
            [
                'label' => (string)__('Content'),
                'items' => [
                    ['icon' => 'ri-draft-line', 'title' => (string)__('Posts and revisions'), 'text' => (string)__('TinyMCE writing, post-specific CSS, translation groups, scheduling, featured images, revision history and a recoverable Bin.')],
                    ['icon' => 'ri-folders-line', 'title' => (string)__('Categories, tags and topics'), 'text' => (string)__('Store-aware editorial terms with trimmed validation, capitalization tools and duplicate-safe bulk creation limited to 100 entries.')],
                    ['icon' => 'ri-user-star-line', 'title' => (string)__('Authors'), 'text' => (string)__('Customer-linked authors with profiles and their own post archives.')],
                    ['icon' => 'ri-store-3-line', 'title' => (string)__('Store-aware URLs'), 'text' => (string)__('The same URL key can be used on separate stores; store records override the global fallback.')],
                ],
            ],
            [
                'label' => (string)__('Storefront'),
                'items' => [
                    ['icon' => 'ri-seo-line', 'title' => (string)__('SEO and routing'), 'text' => (string)__('Editable URL keys, meta fields, canonical URLs, route and suffix settings per scope.')],
                    ['icon' => 'ri-layout-right-line', 'title' => (string)__('Post list, sidebar and widgets'), 'text' => (string)__('A configurable Recent/Popular list header and page size, plus taxonomy and archive widgets with compact native scrolling.')],
                    ['icon' => 'ri-rss-line', 'title' => (string)__('RSS and comments'), 'text' => (string)__('Optional RSS plus native or Disqus comments; both are disabled by default.')],
                    ['icon' => 'ri-image-line', 'title' => (string)__('Resilient media'), 'text' => (string)__('Missing post or WYSIWYG images fall back safely without breaking the article layout.')],
                ],
            ],
            [
                'label' => (string)__('Readers and products'),
                'items' => [
                    ['icon' => 'ri-shopping-bag-3-line', 'title' => (string)__('Articles about a product'), 'text' => (string)__('A widget lists on each product page the posts about it, with their number, a page with all of them and a text when there are none, under the similar products or in a product tab.')],
                    ['icon' => 'ri-share-line', 'title' => (string)__('Sharing'), 'text' => (string)__('The phone\'s own share menu, then WhatsApp, Facebook, X, Pinterest, LinkedIn, Telegram and email, each switched on or off per store view.')],
                    ['icon' => 'ri-thumb-up-line', 'title' => (string)__('Helpful votes'), 'text' => (string)__('One vote per reader, which a second click takes back or changes, limited to chosen customer groups if needed.')],
                    ['icon' => 'ri-eye-line', 'title' => (string)__('Honest view counts'), 'text' => (string)__('Blog authors and the browsers staff mark are not counted, so Popular Posts reflect real readers.')],
                ],
            ],
            [
                'label' => (string)__('Operations'),
                'items' => [
                    ['icon' => 'ri-download-2-line', 'title' => (string)__('Content import and export'), 'text' => (string)__('Import supported blog platforms and export filtered post, category, tag and topic data.')],
                    ['icon' => 'ri-settings-3-line', 'title' => (string)__('Settings transfer'), 'text' => (string)__('Export or atomically restore every Blog setting across Default, Website and Store View scopes.')],
                    ['icon' => 'ri-delete-bin-line', 'title' => (string)__('Safe deletion'), 'text' => (string)__('Move posts to Bin, restore them when needed, or empty the Bin deliberately.')],
                    ['icon' => 'ri-refresh-line', 'title' => (string)__('Fresh pages'), 'text' => (string)__('Saving a post invalidates its Blog cache tags, so listings refresh without a manual Magento cache flush.')],
                ],
            ],
        ];
    }

    public function getSetupSteps(): array
    {
        return [
            [
                'title' => (string)__('Configure the store scope'),
                'text' => (string)__('Choose the scope, enable the Blog, then set its route, URL suffix, name and sidebar behaviour.'),
                'url' => $this->getConfigUrl(),
                'link' => (string)__('Open settings'),
            ],
            [
                'title' => (string)__('Build the taxonomy'),
                'text' => (string)__('Create categories first, then use tags and topics for cross-cutting editorial groups.'),
                'url' => $this->getUrl('smcstylus_blog/category/index'),
                'link' => (string)__('Manage categories'),
            ],
            [
                'title' => (string)__('Add taxonomy in bulk'),
                'text' => (string)__('Paste up to 100 comma- or line-separated names, optionally normalize capitalization, then review the per-Store View duplicate report.'),
                'url' => $this->getUrl('smcstylus_blog/category/index'),
                'link' => (string)__('Open taxonomy'),
            ],
            [
                'title' => (string)__('Add authors'),
                'text' => (string)__('Link an author to a customer account before assigning that author to posts.'),
                'url' => $this->getUrl('smcstylus_blog/author/index'),
                'link' => (string)__('Manage authors'),
            ],
            [
                'title' => (string)__('Write and publish'),
                'text' => (string)__('Use the editor, assign store-aware terms, review SEO fields and publish or schedule the post.'),
                'url' => $this->getUrl('smcstylus_blog/post/index'),
                'link' => (string)__('Manage posts'),
            ],
        ];
    }
}
