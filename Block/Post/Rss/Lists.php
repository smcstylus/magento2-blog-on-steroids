<?php
/**
 * SMCstylus_Blog – the posts RSS feed.
 *
 * Magento's RSS framework does the rendering: it asks this block for an array
 * describing the channel and its entries and writes the XML itself. So this
 * is the whole feed, and all it has to do is answer four questions - may it be
 * served, what is in it, how long may it be cached, and where does it live.
 *
 * Reached at `<route>/post/rss.xml`, which `Controller\Router` resolves, and
 * listed among the storefront's feeds through `getFeeds()`.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Post\Rss;

use Magento\Framework\App\Rss\DataProviderInterface;
use Magento\Framework\App\Rss\UrlBuilderInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Helper\Data;

class Lists extends AbstractBlock implements DataProviderInterface
{
    /** How many of the most recent posts a feed carries. */
    private const ENTRIES = 10;

    /**
     * Ten minutes, which is what Magento's own feeds use.
     *
     * This returned 1, meaning a reader that polls every minute rebuilt the
     * feed and ran its query every time - a cache lifetime short enough to be
     * no cache at all. A blog post does not need to reach a feed reader within
     * the second.
     */
    private const CACHE_SECONDS = 600;

    private StoreManagerInterface $storeManager;

    public function __construct(
        Context $context,
        private readonly UrlBuilderInterface $rssUrlBuilder,
        private readonly Data $helper,
        array $data = []
    ) {
        $this->storeManager = $context->getStoreManager();

        parent::__construct($context, $data);
    }

    /**
     * @throws NoSuchEntityException
     */
    protected function _construct()
    {
        $this->setCacheKey('rss_blog_posts_store_' . $this->getStoreId());

        parent::_construct();
    }

    /**
     * @inheritdoc
     */
    public function isAllowed()
    {
        return $this->helper->isEnabled();
    }

    /**
     * The channel and its entries, as Magento's RSS renderer wants them.
     *
     * @inheritdoc
     * @throws NoSuchEntityException
     */
    public function getRssData()
    {
        $store = $this->storeManager->getStore($this->getStoreId());
        $title = (string)__('List Posts from %1', $store->getFrontendName())->render();

        $data = [
            'title' => $title,
            'description' => $title,
            'link' => $this->getFeedUrl($store),
            'charset' => 'UTF-8',
            'language' => $this->helper->getConfigValue('general/locale/code', $store),
            'entries' => [],
        ];

        $posts = $this->helper->getPostList($this->getStoreId())
            ->addFieldToFilter('in_rss', 1)
            ->setOrder('post_id', 'DESC');
        $posts->getSelect()->limit(self::ENTRIES);

        foreach ($posts->getItems() as $post) {
            $published = (string)$post->getPublishDate();

            $data['entries'][] = [
                'title' => $post->getName(),
                'link' => $post->getUrl(),
                'description' => $post->getShortDescription() ?: (string)__('No summary.'),
                // A post with no publish date would otherwise reach strtotime()
                // as null, which PHP 8.1 deprecates and which answers false.
                'lastUpdate' => $published !== '' ? (int)strtotime($published) : time(),
            ];
        }

        return $data;
    }

    /**
     * Which store's feed is being asked for.
     *
     * `store_id` arrives from the query string, and it was cast to int and
     * used as it stood. Two things followed from that. A value naming no store
     * - `999999`, `abc`, a negative - built a feed for nothing, and `abc`
     * became 0, the admin store, which has no posts. And because the value
     * also goes into this block's cache key, every distinct number anyone sent
     * earned a cache entry of its own, so the cache could be filled with
     * entries for stores that do not exist.
     *
     * A value that names a real store is honoured; anything else falls back to
     * the store the request is already being served for.
     *
     * @return int
     * @throws NoSuchEntityException
     */
    public function getStoreId()
    {
        $asked = $this->getRequest()->getParam('store_id');

        // Zero is excluded on purpose: it is the admin store, which exists but
        // has no storefront, so `?store_id=0` - or `?store_id=abc`, which cast
        // to the same thing - asked for a public feed of nothing.
        if ($asked !== null && ctype_digit((string)$asked) && (int)$asked > 0) {
            try {
                return (int)$this->storeManager->getStore((int)$asked)->getId();
            } catch (NoSuchEntityException $notAStore) {
                // Falls through to the current store.
            }
        }

        return (int)$this->storeManager->getStore()->getId();
    }

    /**
     * @inheritdoc
     */
    public function getCacheLifetime()
    {
        return self::CACHE_SECONDS;
    }

    /**
     * @return array
     */
    public function getFeeds()
    {
        if (!$this->isAllowed()) {
            return [];
        }

        return [
            'label' => __('Posts'),
            'link' => $this->rssUrlBuilder->getUrl(['type' => 'blog_posts']),
        ];
    }

    /**
     * @inheritdoc
     */
    public function isAuthRequired()
    {
        return false;
    }

    /**
     * Where the feed says it lives.
     *
     * The address was written out as `blog/post/rss.xml`, but `blog` is the
     * configurable route prefix: renaming it in `Advanced Settings` left the
     * feed advertising an address that no longer answered. The prefix is read
     * for the store the feed is being built for, which is not necessarily the
     * current one.
     */
    private function getFeedUrl(StoreInterface $store): string
    {
        return rtrim($store->getBaseUrl(), '/')
            . '/' . trim((string)$this->helper->getRoute($store), '/')
            . '/post/rss.xml';
    }
}
