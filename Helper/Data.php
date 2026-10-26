<?php
/**
 * SMCstylus_Blog – Helper: Helper class for Data.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Helper;

use DateTimeZone;
use Exception;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filter\TranslitUrl;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Model\Author;
use SMCstylus\Blog\Model\AuthorFactory;
use SMCstylus\Blog\Model\Category;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Model\Config\Source\SideBarLR;
use SMCstylus\Blog\Model\Post;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\PostHistoryFactory;
use SMCstylus\Blog\Model\ResourceModel\Author\Collection as AuthorCollection;
use SMCstylus\Blog\Model\ResourceModel\Category\Collection as CategoryCollection;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection as PostCollection;
use SMCstylus\Blog\Model\ResourceModel\Tag\Collection as TagCollection;
use SMCstylus\Blog\Model\ResourceModel\Topic\Collection;
use SMCstylus\Blog\Model\Tag;
use SMCstylus\Blog\Model\TagFactory;
use SMCstylus\Blog\Model\Topic;
use SMCstylus\Blog\Model\TopicFactory;
use SMCstylus\MainCore\Helper\AbstractData as CoreHelper;
use SMCstylus\MainCore\Logger\ModuleLoggerTrait;
use SMCstylus\MainCore\Logger\LoggerManager;

/**
 * Class Data
 * @package SMCstylus\Blog\Helper
 */
class Data extends CoreHelper
{
    use ModuleLoggerTrait;
    const CONFIG_MODULE_PATH = 'smcblog';
    const TYPE_POST          = 'post';
    const TYPE_CATEGORY      = 'category';
    const TYPE_TAG           = 'tag';
    const TYPE_TOPIC         = 'topic';
    const TYPE_HISTORY       = 'history';
    const TYPE_AUTHOR        = 'author';
    const TYPE_MONTHLY       = 'month';

    /**
     * @var PostFactory
     */
    public $postFactory;

    /**
     * @var CategoryFactory
     */
    public $categoryFactory;

    /**
     * @var TagFactory
     */
    public $tagFactory;

    /**
     * @var TopicFactory
     */
    public $topicFactory;

    /**
     * @var AuthorFactory
     */
    public $authorFactory;

    /**
     * @var TranslitUrl
     */
    public $translitUrl;

    /**
     * @var DateTime
     */
    public $dateTime;

    /**
     * @var Session
     */
    protected $customerSession;

    /**
     * @var HttpContext
     */
    protected $_httpContext;

    /**
     * @var PostHistoryFactory
     */
    protected $postHistoryFactory;

    /**
     * @var ProductMetadataInterface
     */
    protected $_productMetadata;

    /**
     * @var TimezoneInterface
     */
    protected $timezone;

    /**
     * @var LoggerManager
     */
    private LoggerManager $loggerManager;

    /**
     * Data constructor.
     *
     * @param Context $context
     * @param ObjectManagerInterface $objectManager
     * @param StoreManagerInterface $storeManager
     * @param PostFactory $postFactory
     * @param CategoryFactory $categoryFactory
     * @param TagFactory $tagFactory
     * @param TopicFactory $topicFactory
     * @param AuthorFactory $authorFactory
     * @param PostHistoryFactory $postHistoryFactory
     * @param TranslitUrl $translitUrl
     * @param ProductMetadataInterface $productMetadata
     * @param Session $customerSession
     * @param TimezoneInterface $timezone
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        Context $context,
        ObjectManagerInterface $objectManager,
        StoreManagerInterface $storeManager,
        PostFactory $postFactory,
        CategoryFactory $categoryFactory,
        TagFactory $tagFactory,
        TopicFactory $topicFactory,
        AuthorFactory $authorFactory,
        PostHistoryFactory $postHistoryFactory,
        TranslitUrl $translitUrl,
        ProductMetadataInterface $productMetadata,
        Session $customerSession,
        HttpContext $httpContext,
        DateTime $dateTime,
        TimezoneInterface $timezone,
        LoggerManager $loggerManager
    ) {
        $this->loggerManager = $loggerManager;
        $this->postFactory        = $postFactory;
        $this->categoryFactory    = $categoryFactory;
        $this->tagFactory         = $tagFactory;
        $this->topicFactory       = $topicFactory;
        $this->authorFactory      = $authorFactory;
        $this->postHistoryFactory = $postHistoryFactory;
        $this->translitUrl        = $translitUrl;
        $this->dateTime           = $dateTime;
        $this->customerSession    = $customerSession;
        $this->_httpContext       = $httpContext;
        $this->_productMetadata   = $productMetadata;
        $this->timezone           = $timezone;

        // Positional nulls instead of a named argument: setup:di:compile's
        // constructor validator predates named arguments and reads them
        // positionally, failing the build.
        parent::__construct($context, $objectManager, $storeManager, null, null, $productMetadata);
    }

    /**
     * @return bool
     */
    public function isEnabledReview()
    {
        $groupId = (string)$this->_httpContext->getValue(CustomerContext::CONTEXT_GROUP);
        // No group chosen means everyone may vote. It meant no one: the list
        // has no default, so with voting switched on the buttons never showed.
        $allowedGroups = array_filter(explode(',', (string)$this->getPostViewPageConfig('review_mode')), 'strlen');

        return (bool)$this->getPostViewPageConfig('is_review')
            && (!$allowedGroups || in_array($groupId, $allowedGroups, true));
    }

    /**
     * @return string
     */
    public function getReviewMode()
    {
        $loggedIn = $this->_httpContext->getValue(CustomerContext::CONTEXT_AUTH);
        // As in isEnabledReview(): no group chosen means everyone, guests included.
        $groups = array_filter(explode(',', (string)$this->getPostViewPageConfig('review_mode')), 'strlen');
        $allowsGuests = !$groups || in_array('0', $groups, true);

        return !$loggedIn && $allowsGuests ? '0' : '1';
    }

    /**
     * @return int|null
     */
    public function getCurrentUser()
    {
        return $this->customerSession->getId();
    }

    /**
     * @return int|null
     */
    public function getCustomerIdByContext()
    {
        return $this->_httpContext->getValue('smcstylus_customer_id') ?: $this->customerSession->getId();
    }

    /**
     * @return int
     * @throws NoSuchEntityException
     */
    public function getCurrentStoreId()
    {
        return $this->storeManager->getStore()->getId();
    }

    /**
     * @return bool
     */
    public function isLogin()
    {
        return $this->_httpContext->getValue(CustomerContext::CONTEXT_AUTH);
    }

    /**
     * @return bool
     */
    public function isAuthor()
    {
        $collection = $this->getAuthorCollection();

        return empty($collection->getSize());
    }

    /**
     * @return mixed
     */
    public function isEnabledAuthor()
    {
        if (!$this->_httpContext->getValue(CustomerContext::CONTEXT_AUTH)) {
            return false;
        }

        return (bool)$this->getCurrentAuthor();
    }

    /**
     * Set Customer Id in Context
     */
    public function setCustomerContextId()
    {
        $customer = $this->customerSession->getCustomerData();
        if (!$this->_httpContext->getValue('smcstylus_customer_id') && $customer) {
            $this->_httpContext->setValue('smcstylus_customer_id', $customer->getId(), 0);
        }
    }

    /**
     * @return DataObject
     */
    public function getCurrentAuthor()
    {
        return $this->getAuthorCollection()?->getFirstItem();
    }

    /**
     * @return AbstractCollection
     */
    public function getAuthorCollection()
    {
        $customerId = $this->getCustomerIdByContext();

        if (!$customerId) {
            return null;
        }

        return $this->getFactoryByType('author')->create()->getCollection()
            ->addFieldToFilter('customer_id', $customerId);
    }

    /**
     * @return Image
     */
    public function getImageHelper()
    {
        return $this->objectManager->get(Image::class);
    }

    /**
     * @param $code
     * @param null $storeId
     *
     * @return mixed
     */
    public function getBlogConfig($code, $storeId = null)
    {
        $path = self::CONFIG_MODULE_PATH . ($code !== '' ? '/' . $code : '');

        return $this->getConfigValue($path, $storeId);
    }

    /**
     * @param null $storeId
     *
     * @return array|mixed|string
     */
    public function getSidebarLayout($storeId = null)
    {
        $configured = $this->getConfigValue(
            self::CONFIG_MODULE_PATH . '/sidebar/sidebar_left_right',
            $storeId
        );

        // The two historical numeric values name a side; anything else is
        // already a layout handle and is passed through.
        if ($configured == 0) {
            return SideBarLR::LEFT;
        }

        return $configured == 1 ? SideBarLR::RIGHT : $configured;
    }

    /**
     * @param $code
     * @param null $storeId
     *
     * @return mixed
     */
    public function getDisplayConfig($code, $storeId = null)
    {
        return $this->getBlogConfig('display/' . $code, $storeId);
    }

    /**
     * @param $code
     * @param null $storeId
     *
     * @return mixed
     */
    public function getPostViewPageConfig($code, $storeId = null)
    {
        // The related-posts fields have a group of their own.
        $group = in_array($code, ['enable_post', 'related_post', 'related_mode', 'title'], true) ? 'related_posts' : 'post_view';

        return $this->getBlogConfig('post_view_content/' . $group . '/' . $code, $storeId);
    }

    public function getRelatedPostsConfig($code, $storeId = null)
    {
        return $this->getBlogConfig('post_view_content/related_posts/' . $code, $storeId);
    }

    /**
     * @param $code
     * @param null $storeId
     *
     * @return mixed
     */
    public function getProductPostConfig($code, $storeId = null)
    {
        return $this->getBlogConfig('post_view_content/post_products/' . $code, $storeId);
    }

    /**
     * @param $code
     * @param null $storeId
     *
     * @return mixed
     */
    public function getSidebarConfig($code, $storeId = null)
    {
        return $this->getBlogConfig('sidebar/' . $code, $storeId);
    }

    /**
     * @param $code
     * @param null $storeId
     *
     * @return mixed
     */
    /**
     * Every comment setting lives under `comment/`, including the one that
     * chooses between native, Disqus and none.
     *
     * That one had drifted into Post View, so the field deciding which of the
     * others apply sat in a different section from all of them, and this
     * method carried a special case to go and find it. `MoveCommentTypeSetting`
     * carried each scope's saved choice back, so the special case is gone.
     */
    public function getCommentConfig($code, $storeId = null)
    {
        return $this->getBlogConfig('comment/' . $code, $storeId);
    }

    /**
     * @return mixed
     */
    public function showAuthorInfo($storeId = null)
    {
        return $this->getPostViewPageConfig('display_author', $storeId);
    }

    /**
     * @param null $store
     *
     * @return string
     */
    public function getBlogName($store = null)
    {
        return $this->getDisplayConfig('name', $store) ?: __('Blog');
    }

    /**
     * @param null $store
     *
     * @return string
     */
    public function getRoute($store = null)
    {
        return $this->getDisplayConfig('url_prefix', $store) ?: 'blog';
    }

    /**
     * @param null $store
     *
     * @return mixed
     */
    public function getUrlSuffix($store = null)
    {
        $suffix = $this->getDisplayConfig('url_suffix', $store);

        return $suffix ? '.' . $suffix : '';
    }

    /**
     * Get current theme id
     * @return mixed
     */
    public function getCurrentThemeId()
    {
        return $this->getConfigValue(DesignInterface::XML_PATH_THEME_ID);
    }

    /**
     * @param null $type
     * @param null $id
     * @param null $storeId
     *
     * @return PostCollection
     * @throws NoSuchEntityException
     */
    public function getPostCollection($type = null, $id = null, $storeId = null)
    {
        if ($id === null) {
            $id = $this->_request->getParam('id');
        }

        /** @var PostCollection $collection */
        $collection = $this->getPostList($storeId);

        switch ($type) {
            case self::TYPE_AUTHOR:
                $collection->addFieldToFilter('author_id', $id);
                break;
            case self::TYPE_CATEGORY:
                $collection->join(
                    ['category' => $collection->getTable('smcstylus_blog_post_category')],
                    'main_table.post_id=category.post_id AND category.category_id=' . (int)$id,
                    ['position']
                );
                $collection->getSelect()->order('position asc');
                break;
            case self::TYPE_TAG:
                $collection->join(
                    ['tag' => $collection->getTable('smcstylus_blog_post_tag')],
                    'main_table.post_id=tag.post_id AND tag.tag_id=' . (int)$id,
                    ['position']
                );
                $collection->getSelect()->order('position asc');
                break;
            case self::TYPE_TOPIC:
                $collection->join(
                    ['topic' => $collection->getTable('smcstylus_blog_post_topic')],
                    'main_table.post_id=topic.post_id AND topic.topic_id=' . (int)$id,
                    ['position']
                );
                $collection->getSelect()->order('position asc');
                break;
            case self::TYPE_MONTHLY:
                $collection->addFieldToFilter('publish_date', ['like' => $id . '%']);
                break;
        }

        return $collection;
    }

    /**
     * Whether the post's publish date has come. Dates are stored in UTC.
     */
    public function isPublished($post): bool
    {
        $date = (string)$post->getData('publish_date');

        return $date === '' || strtotime($date . ' UTC') <= time();
    }

    /**
     * @param null $storeId
     *
     * @return PostCollection
     * @throws NoSuchEntityException
     */
    public function getPostList($storeId = null)
    {
        return $this->getObjectList(self::TYPE_POST, $storeId)
            ->addFieldToFilter('publish_date', ['to' => $this->dateTime->date()])
            ->setOrder('publish_date', 'desc');
    }

    /**
     * @param $array
     *
     * @return \Magento\Sales\Model\ResourceModel\Collection\AbstractCollection
     */
    public function getCategoryCollection($array)
    {
        try {
            $collection = $this->getObjectList(self::TYPE_CATEGORY)
                ->addFieldToFilter('category_id', ['in' => $array]);

            return $collection;
        } catch (Exception $exception) {
            $this->logError($exception->getMessage());
        }

        return null;
    }

    /**
     * Get object collection (Category, Tag, Post, Topic)
     *
     * @param null $type
     * @param null $storeId
     *
     * @return AuthorCollection|CategoryCollection|PostCollection|TagCollection|Collection
     * @throws NoSuchEntityException
     */
    public function getObjectList($type = null, $storeId = null)
    {
        $collection = $this->getFactoryByType($type)->create()->getCollection()
            ->addFieldToFilter('enabled', 1);

        return $this->addStoreFilter($collection, $storeId);
    }

    /**
     * @param $collection
     * @param null $storeId
     *
     * @return mixed
     * @throws NoSuchEntityException
     */
    public function addStoreFilter($collection, $storeId = null)
    {
        $storeId = $storeId ?? $this->storeManager->getStore()->getId();

        // A record belongs to a store either explicitly or by being global.
        $collection->addFieldToFilter('store_ids', [
            ['finset' => Store::DEFAULT_STORE_ID],
            ['finset' => $storeId]
        ]);

        return $collection;
    }

    /**
     * @param $post
     * @param bool $modify
     *
     * @return Author
     */
    public function getAuthorByPost($post, $modify = false)
    {
        $authorId = $modify ? $post->getModifierId() : $post->getAuthorId();
        $author = $this->authorFactory->create();

        return $authorId ? $author->load($authorId) : $author;
    }

    /**
     * @param null $urlKey
     * @param null $type
     * @param null $store
     *
     * @return string
     */
    public function getBlogUrl($urlKey = null, $type = null, $store = null)
    {
        if (is_object($urlKey)) {
            $urlKey = $urlKey->getUrlKey();
        }

        $path = $this->getRoute($store) . '/' . ($type ? $type . '/' : '') . $urlKey;

        // For a named store view the address is built by a storefront url
        // builder of its own: the request's builder ignored the store, and in
        // the admin it is the admin's, which made `/admin/blog/post/...key/..`
        // of every post link. A fresh one, because `_scope` sticks to a
        // builder once set.
        $url = $store === null
            ? $this->getUrl($path)
            : $this->objectManager->create(\Magento\Framework\Url::class)->getUrl($path, ['_scope' => $store, '_nosid' => true]);

        // Blog addresses are plain paths, so anything the url builder appends
        // as a query string is dropped.
        $url = explode('?', (string)$url)[0];

        return rtrim($url, '/') . $this->getUrlSuffix($store);
    }

    /**
     * @param $value
     * @param null $code
     * @param null $type
     *
     * @return Author|Category|Post|Tag|Topic
     */
    public function getObjectByParam($value, $code = null, $type = null)
    {
        $type = $type ?: self::TYPE_POST;
        $object = $this->getFactoryByType($type)->create();

        if ($code !== 'url_key' || !$this->isStoreScopedUrlEntity($object)) {
            return $object->load($value, $code);
        }

        $resource = $object->getResource();
        $connection = $resource->getConnection();
        $storeIds = $connection->quoteIdentifier('store_ids');
        $storeId = (int) $this->storeManager->getStore()->getId();
        $specificStore = sprintf('FIND_IN_SET(%d, %s) AND NOT FIND_IN_SET(0, %s)', $storeId, $storeIds, $storeIds);
        $globalStore = sprintf('FIND_IN_SET(0, %s)', $storeIds);

        $id = $connection->fetchOne(
            $connection->select()
                ->from($resource->getMainTable(), $resource->getIdFieldName())
                ->where('url_key = ?', (string) $value)
                ->where(sprintf('(%s OR %s)', $specificStore, $globalStore))
                ->order(new \Zend_Db_Expr($specificStore . ' DESC'))
                ->order($resource->getIdFieldName() . ' ASC')
                ->limit(1)
        );

        if ($id) {
            $object->load($id);
        }

        return $object;
    }

    /**
     * @param $type
     *
     * @return AuthorFactory|CategoryFactory|PostFactory|TagFactory|TopicFactory
     */
    public function getFactoryByType($type = null)
    {
        $factories = [
            self::TYPE_CATEGORY => $this->categoryFactory,
            self::TYPE_TAG      => $this->tagFactory,
            self::TYPE_AUTHOR   => $this->authorFactory,
            self::TYPE_TOPIC    => $this->topicFactory,
            self::TYPE_HISTORY  => $this->postHistoryFactory
        ];

        return $factories[$type] ?? $this->postFactory;
    }

    /**
     * Generate url_key for post, tag, topic, category, author
     *
     * @param $resource
     * @param $object
     * @param $name
     *
     * @return string
     * @throws LocalizedException
     */
    public function generateUrlKey($resource, $object, $name)
    {
        $attempt = -1;
        do {
            if ($attempt++ >= 10) {
                throw new LocalizedException(__('Unable to generate url key. Please check the setting and try again.'));
            }

            $urlKey = $this->transliterate($name);
            $urlKey = $this->translitUrl->filter($urlKey);
            
            if ($urlKey) {
                $urlKey .= ($attempt ?: '');
            }
        } while ($this->checkUrlKey($resource, $object, $urlKey));

        return $urlKey;
    }

    /**
     * Transliterate accented characters to ASCII equivalents
     *
     * @param string $string
     * @return string
     */
    public function transliterate($string)
    {
        $map = [
            'ș' => 's', 'ț' => 't', 'ă' => 'a', 'î' => 'i', 'â' => 'a',
            'Ș' => 's', 'Ț' => 't', 'Ă' => 'a', 'Î' => 'i', 'Â' => 'a',
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae',
            'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i',
            'î' => 'i', 'ï' => 'i', 'ð' => 'd', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o',
            'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ý' => 'y', 'þ' => 'th', 'ÿ' => 'y', 'ā' => 'a', 'ē' => 'e', 'ī' => 'i', 'ō' => 'o',
            'ū' => 'u', 'œ' => 'oe', 'ß' => 'ss', 'ǵ' => 'g', 'ķ' => 'k', 'ĺ' => 'l', 'ļ' => 'l',
            'ń' => 'n', 'ņ' => 'n', 'ő' => 'o', 'ŕ' => 'r', 'ŗ' => 'r', 'ś' => 's', 'ť' => 't',
            'ų' => 'u', 'ű' => 'u', 'ź' => 'z', 'ż' => 'z', 'č' => 'c', 'ď' => 'd', 'ě' => 'e',
            'ľ' => 'l', 'ň' => 'n', 'ř' => 'r', 'š' => 's', 'ž' => 'z', 'đ' => 'd', 'ƒ' => 'f',
            'ğ' => 'g', 'ı' => 'i', 'İ' => 'i', 'ł' => 'l', 'ń' => 'n', 'ň' => 'n', 'ő' => 'o',
            'œ' => 'oe', 'ŕ' => 'r', 'ř' => 'r', 'ś' => 's', 'ş' => 's', 'š' => 's', 'ţ' => 't',
            'ť' => 't', 'ů' => 'u', 'ű' => 'u', 'Ÿ' => 'y', 'ź' => 'z', 'ż' => 'z', 'ž' => 'z',
        ];

        return strtr($string, $map);
    }

    /**
     * @param $resource
     * @param $object
     * @param $urlKey
     *
     * @return bool
     */
    public function checkUrlKey($resource, $object, $urlKey)
    {
        if (empty($urlKey)) {
            return true;
        }

        $adapter = $resource->getConnection();
        $select  = $adapter->select()
            ->from($resource->getMainTable(), '*')
            ->where('url_key = :url_key');

        $binds = ['url_key' => (string) $urlKey];

        if ($id = $object->getId()) {
            $select->where($resource->getIdFieldName() . ' != :object_id');
            $binds['object_id'] = (int) $id;
        }

        if ($this->isStoreScopedUrlEntity($object)) {
            $storeIds = $this->getUrlKeyStoreIds($object);
            $storeColumn = $adapter->quoteIdentifier('store_ids');

            if (in_array(0, $storeIds, true)) {
                $select->where(sprintf('FIND_IN_SET(0, %s)', $storeColumn));
            } else {
                $conditions = [sprintf('FIND_IN_SET(0, %s) = 0', $storeColumn)];
                foreach ($storeIds as $index => $storeId) {
                    $bind = 'store_id_' . $index;
                    $conditions[] = sprintf('FIND_IN_SET(:%s, %s)', $bind, $storeColumn);
                    $binds[$bind] = $storeId;
                }
                $select->where(implode(' AND ', $conditions));
            }
        }

        return $adapter->fetchOne($select, $binds);
    }

    /**
     * URL keys are store-scoped for content that has a store_ids column.
     */
    private function isStoreScopedUrlEntity($object): bool
    {
        return $object instanceof Post
            || $object instanceof Category
            || $object instanceof Tag
            || $object instanceof Topic;
    }

    /**
     * @return int[]
     */
    private function getUrlKeyStoreIds($object): array
    {
        $storeIds = $object->getData('store_ids');
        if (is_array($storeIds)) {
            $storeIds = $storeIds;
        } elseif ($storeIds === null || $storeIds === '') {
            $storeIds = [(int) $this->storeManager->getStore()->getId()];
        } else {
            $storeIds = explode(',', (string) $storeIds);
        }

        $storeIds = array_map('intval', $storeIds);

        return array_values(array_unique(array_filter($storeIds, static fn (int $storeId): bool => $storeId >= 0)));
    }

    /**
     * get date formatted
     *
     * @param $date
     * @param bool $monthly
     *
     * @return false|string
     * @throws Exception
     */
    public function getDateFormat($date, $monthly = false)
    {
        $dateType = $this->getBlogConfig($monthly ? 'sidebar/monthly_archive/date_type_monthly' : 'post_view_content/post_view/date_type');
        $customFormat = $monthly ? 'Y-m-d' : ($this->getBlogConfig('post_view_content/post_view/date_format_custom') ?: 'Y-m-d');

        if ($dateType === 'custom') {
            $dateTime = new \DateTime($date, new DateTimeZone('UTC'));
            $dateTime->setTimezone(new DateTimeZone($this->getTimezone()));
            return $dateTime->format($customFormat);
        }

        $format = \IntlDateFormatter::MEDIUM;
        switch ($dateType) {
            case 'short':
                $format = \IntlDateFormatter::SHORT;
                break;
            case 'medium':
                $format = \IntlDateFormatter::MEDIUM;
                break;
            case 'long':
                $format = \IntlDateFormatter::LONG;
                break;
            case 'full':
                $format = \IntlDateFormatter::FULL;
                break;
            default:
                // If it's a direct PHP format from the old list
                $dateTime = new \DateTime($date, new DateTimeZone('UTC'));
                $dateTime->setTimezone(new DateTimeZone($this->getTimezone()));
                return $dateTime->format($dateType ?: 'Y-m-d');
        }

        return $this->timezone->formatDateTime(
            $date,
            $format,
            \IntlDateFormatter::NONE
        );
    }

    /**
     * @param $post
     *
     * @return mixed
     * @throws Exception
     */
    public function formatPublishDate($post)
    {
        $stored = (string)$post->getData('publish_date');

        // A post that was never published has no date to convert, and handing
        // null to DateTime is a TypeError on PHP 8. Callers wrap this in a
        // try/catch that quietly yields an empty list, so a single such post
        // used to empty an entire author page.
        if ($stored === '') {
            return $post;
        }

        $published = new \DateTime($stored, new DateTimeZone('UTC'));
        $published->setTimezone(new DateTimeZone($this->getTimezone()));

        $post->setData('publish_date', $published->format('m/d/Y H:i:s'));

        return $post;
    }

    /**
     * get configuration zone
     * @return mixed
     */
    public function getTimezone()
    {
        return $this->getConfigValue('general/locale/timezone');
    }

    /**
     * @param $route
     * @param array $params
     *
     * @return string
     */
    public function getUrl($route, $params = [])
    {
        return $this->_urlBuilder->getUrl($route, $params);
    }

    /**
     * @param $object
     *
     * @return bool
     * @throws NoSuchEntityException
     */
    public function checkStore($object)
    {
        $stores = explode(',', $object->getStoreIds() ?? '');
        $currentStoreId = (string)$this->storeManager->getStore()->getId();

        return in_array('0', $stores, true) || in_array($currentStoreId, $stores, true);
    }

    /**
     * @param $title
     *
     * @return mixed|null
     * @throws NoSuchEntityException
     */
    public function getMetaTitleByStoreId($title)
    {
        if (!$title) {
            return null;
        }

        // The field holds either a plain title or a per-store map of them.
        $decoded = json_decode($title, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            $decoded = ['0' => $title];
        }

        return $decoded[$this->storeManager->getStore()->getId()] ?? $decoded[0] ?? null;
    }

    /**
     * @param array $data
     *
     * @return array
     */
    public function handleSeoValueBeforeSave(array &$data)
    {
        $seoFields = ['meta_title', 'meta_description', 'meta_keywords', 'meta_robots'];

        foreach ($seoFields as $field) {
            if (!isset($data[$field])) {
                continue;
            }

            if (is_array($data[$field])) {
                $filtered = [];
                foreach ($data[$field] as $k => $v) {
                    if ($v !== null && !(is_string($v) && trim($v) === '')) {
                        $filtered[$k] = $v;
                    }
                }

                if (!empty($filtered)) {
                    $data[$field] = json_encode($filtered, JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT);
                } else {
                    $data[$field] = null;
                }
            } else {
                if ($data[$field] === null || (is_string($data[$field]) && trim($data[$field]) === '')) {
                    $data[$field] = null;
                }
            }
        }

    }

    /**
     * @param int $limit
     * @param null $storeId
     * @return PostCollection
     * @throws NoSuchEntityException
     */
    public function getRecentPosts($limit = 5, $storeId = null)
    {
        return $this->getPostList($storeId)->setPageSize($limit);
    }

    /**
     * @param int $limit
     * @param null $storeId
     * @return PostCollection
     * @throws NoSuchEntityException
     */
    public function getPopularPosts($limit = 5, $storeId = null)
    {
        // Most read first, by the view counter the sidebar's Popular tab reads
        // too. This sorted by the posts table's own `views` column, which
        // nothing fills, so "popular" came out as newest first.
        $collection = $this->getPostList($storeId);
        $collection->getSelect()
            ->joinLeft(
                ['traffic' => $collection->getTable('smcstylus_blog_post_traffic')],
                'traffic.post_id = main_table.post_id',
                []
            )
            ->order(new \Zend_Db_Expr('COALESCE(traffic.view_count, 0) DESC'));

        return $collection->setPageSize($limit);
    }

    /**
     * @param null $storeId
     * @return string
     */
    public function getCustomCss($storeId = null)
    {
        return (string)$this->getBlogConfig('advanced/custom_css', $storeId);
    }

    /**
     * @param null $storeId
     * @return string
     */
    public function getCustomJs($storeId = null)
    {
        return (string)$this->getBlogConfig('advanced/custom_js', $storeId);
    }
}
