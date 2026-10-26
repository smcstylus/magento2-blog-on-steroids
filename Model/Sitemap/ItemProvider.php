<?php
/**
 * SMCstylus_Blog – the blog in Magento's XML sitemap.
 *
 * Adds the blog's home page, its published posts and its categories to the
 * sitemap Magento generates for each store view (Marketing > Site Map). A
 * scheduled post is left out until its publish date, like everywhere else.
 * Off for a store view whose blog is off, or when Blog > XML Sitemap says so.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Sitemap;

use Magento\Sitemap\Model\ItemProvider\ItemProviderInterface;
use Magento\Sitemap\Model\SitemapItemInterfaceFactory;
use SMCstylus\Blog\Helper\Data;

class ItemProvider implements ItemProviderInterface
{
    public function __construct(
        private readonly Data $helper,
        private readonly SitemapItemInterfaceFactory $itemFactory
    ) {
    }

    public function getItems($storeId)
    {
        if (!$this->helper->isEnabled($storeId) || !$this->helper->getBlogConfig('sitemap/enabled', $storeId)) {
            return [];
        }

        $priority = (string)($this->helper->getBlogConfig('sitemap/priority', $storeId) ?: '0.5');
        $frequency = (string)($this->helper->getBlogConfig('sitemap/changefreq', $storeId) ?: 'weekly');
        $route = trim((string)$this->helper->getRoute($storeId), '/');
        $suffix = (string)$this->helper->getUrlSuffix($storeId);
        $item = fn (string $url, ?string $updatedAt) => $this->itemFactory->create([
            'url' => $url,
            'updatedAt' => $updatedAt,
            'priority' => $priority,
            'changeFrequency' => $frequency,
        ]);

        $items = [$item($route, null)];
        foreach ($this->helper->getPostList($storeId) as $post) {
            $items[] = $item($route . '/post/' . $post->getUrlKey() . $suffix, $post->getUpdatedAt() ?: $post->getPublishDate());
        }
        foreach ($this->helper->getObjectList(Data::TYPE_CATEGORY, $storeId)->addFieldToFilter('level', ['gt' => 0]) as $category) {
            $items[] = $item($route . '/category/' . $category->getUrlKey() . $suffix, $category->getUpdatedAt());
        }

        return $items;
    }
}
