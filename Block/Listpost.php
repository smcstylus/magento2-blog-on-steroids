<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Listpost.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block;

use Exception;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Theme\Block\Html\Pager;
use SMCstylus\Blog\Model\Config\Source\DisplayType;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;

/**
 * Class Listpost
 * @package SMCstylus\Blog\Block\Post
 */
class Listpost extends Frontend
{
    /**
     * @return Collection
     * @throws LocalizedException
     */
    public function getPostCollection()
    {
        $collection = $this->getCollection();

        if ($collection && $collection->getSize()) {
            $pager = $this->getLayout()->createBlock(Pager::class, 'smcstylus_blog.post.pager');

            $perPageValues = (string) $this->helperData
                ->getDisplayConfig('pagination', $this->store->getStore()->getId());

            $perPageValues = array_filter(array_map('trim', explode(',', $perPageValues ?? '')));

            // Use default values if config is empty
            if (empty($perPageValues)) {
                $perPageValues = ['10', '20', '50'];
            }

            $perPageValues = array_combine($perPageValues, $perPageValues);

            $pager->setAvailableLimit($perPageValues)
                ->setCollection($collection);

            $pager->setData('show_text', $this->helperData->getBlogConfig('list_post_content/list_post/pagination_text') ?: __('Show'));
            $pager->setData('per_page_text', $this->helperData->getBlogConfig('list_post_content/list_post/per_page_text') ?: __('per page'));
            $pager->setData('page_text', $this->helperData->getBlogConfig('list_post_content/list_post/page_text') ?: __('Page'));
            $pager->setData('item_text', $this->helperData->getBlogConfig('list_post_content/list_post/item_text') ?: __('Item'));
            $pager->setData('items_text', $this->helperData->getBlogConfig('list_post_content/list_post/items_text') ?: __('Item(s)'));
            $pager->setData('previous_text', $this->helperData->getBlogConfig('list_post_content/list_post/previous_text') ?: __('Previous'));
            $pager->setData('next_text', $this->helperData->getBlogConfig('list_post_content/list_post/next_text') ?: __('Next'));
            $pager->setData('current_page_text', $this->helperData->getBlogConfig('list_post_content/list_post/current_page_text') ?: __('You\'re currently reading page'));
            $pager->setData('show_per_page', true);
            if ($this->isPostFilterVisible()) {
                $pager->setData('show_per_page', false);
            }
            $pager->setData('show_amounts', true);
            $pager->setTemplate('SMCstylus_Blog::post/pager.phtml');

            $this->setChild('pager', $pager);
        }

        return $collection;
    }

    /**
     * find /n in text
     *
     * @param $description
     *
     * @return string
     */
    public function maxShortDescription($description)
    {
        if (is_string($description)) {
            $html = '';
            foreach (explode("\n", trim($description)) as $value) {
                $html .= '<p>' . $this->escapeHtml($value) . '</p>';
            }

            return $html;
        }

        return $description;
    }

    /**
     * @return Collection
     */
    protected function getCollection()
    {
        try {
            $collection = $this->helperData->getPostCollection(null, null, $this->store->getStore()->getId());
            if ($this->isPostFilterVisible() && $this->getPostSort() === 'popular') {
                // By the view counter the post pages fill, as the sidebar and the popular posts
                // under a post do; the posts table's own `views` column is never filled.
                $collection->getSelect()->reset(Select::ORDER)
                    ->joinLeft(
                        ['traffic' => $collection->getTable('smcstylus_blog_post_traffic')],
                        'traffic.post_id = main_table.post_id',
                        []
                    )
                    ->order(new \Zend_Db_Expr('COALESCE(traffic.view_count, 0) DESC'))
                    ->order('main_table.publish_date DESC');
            }

            return $collection;
        } catch (Exception $exception) {
            $this->_logger->error($exception->getMessage());
        }

        return null;
    }

    public function isPostFilterVisible(): bool
    {
        return $this->getRequest()->getFullActionName() === 'smcstylus_blog_post_index'
            && (bool)$this->helperData->getDisplayConfig('show_post_filter', $this->store->getStore()->getId());
    }

    public function isPostCountVisible(): bool
    {
        return (bool)$this->helperData->getDisplayConfig('show_post_count', $this->store->getStore()->getId());
    }

    public function getPostSort(): string
    {
        return $this->getRequest()->getParam('sort') === 'popular' ? 'popular' : 'recent';
    }

    public function getPostSortUrl(string $sort): string
    {
        return $this->helperData->getUrl($this->helperData->getRoute(), ['_query' => ['sort' => $sort]]);
    }

    public function getFirstPostDate(): string
    {
        try {
            $collection = $this->helperData->getPostList($this->store->getStore()->getId());
            $collection->getSelect()->reset(Select::ORDER)->order('main_table.publish_date ASC');
            $post = $collection->setPageSize(1)->getFirstItem();

            return $post->getId() ? (string)$this->getDateFormat($post->getPublishDate()) : '';
        } catch (Exception $exception) {
            $this->_logger->error($exception->getMessage());
            return '';
        }
    }

    /**
     * @return string
     */
    public function getPagerHtml()
    {
        return $this->getChildHtml('pager');
    }

    /**
     * @return bool
     */
    public function isGridView()
    {
        return $this->helperData->getDisplayConfig('display_style') == DisplayType::GRID;
    }

    /**
     * @return Listpost
     * @throws LocalizedException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    protected function _prepareLayout()
    {
        $breadcrumbs = $this->getLayout()->getBlock('breadcrumbs');

        if ($breadcrumbs) {
            $breadcrumbs->addCrumb('home', [
                'label' => __('Home'),
                'title' => __('Go to Home Page'),
                'link' => $this->_storeManager->getStore()->getBaseUrl()
            ]);

            // The blog's crumb links to the blog from every page but its own.
            $blogName = $this->helperData->getBlogName();
            $onBlogHome = $this->getRequest()->getFullActionName() === 'smcstylus_blog_post_index';
            $breadcrumbs->addCrumb($this->helperData->getRoute(), [
                'label' => $blogName,
                'title' => $blogName,
                'link' => $onBlogHome ? null : $this->helperData->getBlogUrl(),
            ]);
        }

        $this->applySeoCode();

        return parent::_prepareLayout();
    }

    /**
     * @return $this
     * @throws LocalizedException
     */
    public function applySeoCode()
    {
        $this->pageConfig->getTitle()->set(join($this->getTitleSeparator(), array_reverse($this->getBlogTitle(true))));

        $object      = $this->getBlogObject();
        $storeId     = $this->store->getStore()->getId();
        $description = $object ? $this->getMetaFieldByStoreId($object->getMetaDescription(), $storeId) : null;
        $this->pageConfig->setDescription($description);

        $keywords = $object ? $this->getMetaFieldByStoreId($object->getMetaKeywords(), $storeId) : null;
        $this->pageConfig->setKeywords($keywords);

        $robots = $object ? $this->getMetaRobotsByStoreId($object->getMetaRobots(), $storeId) : null;
        $this->pageConfig->setRobots($robots);

        $url = $object ? $object->getUrl() : null;

        if ($this->getRequest()->getFullActionName() === 'smcstylus_blog_post_view' && $url) {
            $this->pageConfig->addRemotePageAsset(
                $url,
                'canonical',
                ['attributes' => ['rel' => 'canonical']]
            );
        }
        $pageMainTitle = $this->getLayout()->getBlock('page.main.title');
        if ($pageMainTitle) {
            if ($this->getRequest()->getFullActionName() === 'smcstylus_blog_post_index'
                && !$this->helperData->getDisplayConfig('show_blog_title', $storeId)
            ) {
                $this->getLayout()->unsetElement('page.main.title');
            } else {
                $pageMainTitle->setPageTitle($this->getBlogTitle());
            }
        }

        return $this;
    }

    /**
     * Retrieve HTML title value separator (with space)
     *
     * @return string
     */
    public function getTitleSeparator()
    {
        // Magento's own separator, so a blog page reads like the rest of the site.
        return ' ' . (string)$this->helperData->getConfigValue('catalog/seo/title_separator') . ' ';
    }

    /**
     * @param bool $meta
     *
     * @return array|Phrase
     */
    public function getBlogTitle($meta = false)
    {
        $pageTitle = trim((string)$this->helperData->getDisplayConfig('name')) ?: __('Blog');
        if ($meta) {
            return [$pageTitle];
        }

        return $pageTitle;
    }

    /**
     * @param string|null $jsonValue
     * @param int $storeId
     *
     * @return string|null
     */
    protected function getMetaFieldByStoreId(?string $jsonValue, $storeId): ?string
    {
        if (empty($jsonValue)) {
            return null;
        }

        // The field holds either one value or a map of them, one per store.
        $perStore = json_decode($jsonValue, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($perStore)) {
            return $jsonValue;
        }

        return $perStore[$storeId] ?? $perStore[0] ?? null;
    }

    /**
     * @param $robots
     * @param $storeId
     *tt
     * @return mixed
     */
    protected function getMetaRobotsByStoreId($robots, $storeId)
    {
        // The robots field is stored and read exactly like the others; this
        // was a second copy of the method above it.
        return $this->getMetaFieldByStoreId($robots === null ? null : (string)$robots, $storeId);
    }
}
