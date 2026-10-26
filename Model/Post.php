<?php
/**
 * SMCstylus_Blog – Model: Data model for Post.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model;

use Exception;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Config\Source\RelatedPostFilterType;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Post as PostResource;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory as PostCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Tag\CollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Topic\CollectionFactory as TopicCollectionFactory;

/**
 * @method Post setName($name)
 * @method Post setShortDescription($shortDescription)
 * @method Post setPostContent($postContent)
 * @method Post setImage($image)
 * @method Post setViews($views)
 * @method Post setEnabled($enabled)
 * @method Post setUrlKey($urlKey)
 * @method Post setInRss($inRss)
 * @method Post setAllowComment($allowComment)
 * @method Post setMetaTitle($metaTitle)
 * @method Post setMetaDescription($metaDescription)
 * @method Post setMetaKeywords($metaKeywords)
 * @method Post setMetaRobots($metaRobots)
 * @method mixed getName()
 * @method mixed getPostContent()
 * @method mixed getImage()
 * @method mixed getViews()
 * @method mixed getEnabled()
 * @method mixed getUrlKey()
 * @method mixed getInRss()
 * @method mixed getAllowComment()
 * @method mixed getMetaTitle()
 * @method mixed getMetaDescription()
 * @method mixed getMetaKeywords()
 * @method mixed getMetaRobots()
 * @method Post setCreatedAt(string $createdAt)
 * @method string getCreatedAt()
 * @method Post setUpdatedAt(string $updatedAt)
 * @method string getUpdatedAt()
 * @method Post setTagsData(array $data)
 * @method Post setTopicsData(array $data)
 * @method Post setProductsData(array $data)
 * @method array getTagsData()
 * @method array getProductsData()
 * @method array getTopicsData()
 * @method Post setIsChangedTagList(bool $flag)
 * @method Post setIsChangedProductList(bool $flag)
 * @method Post setIsChangedTopicList(bool $flag)
 * @method Post setIsChangedCategoryList(bool $flag)
 * @method bool getIsChangedTagList()
 * @method bool getIsChangedTopicList()
 * @method bool getIsChangedCategoryList()
 * @method Post setAffectedTagIds(array $ids)
 * @method Post setAffectedEntityIds(array $ids)
 * @method Post setAffectedTopicIds(array $ids)
 * @method Post setAffectedCategoryIds(array $ids)
 * @method bool getAffectedTagIds()
 * @method bool getAffectedTopicIds()
 * @method bool getAffectedCategoryIds()
 * @method array getCategoriesIds()
 * @method Post setCategoriesIds(array $categoryIds)
 * @method array getTagsIds()
 * @method Post setTagsIds(array $tagIds)
 * @method array getTopicsIds()
 * @method Post setTopicsIds(array $topicIds)
 */
class Post extends AbstractModel implements IdentityInterface
{
    /**
     * Cache tag
     *
     * @var string
     */
    const CACHE_TAG = 'smcstylus_blog_post';

    /**
     * How many words a shortened description keeps.
     */
    public const SHORT_DESCRIPTION_WORDS = 20;

    /**
     * Cache tag
     *
     * @var string
     */
    protected $_cacheTag = 'smcstylus_blog_post';

    /**
     * Event prefix
     *
     * @var string
     */
    protected $_eventPrefix = 'smcstylus_blog_post';

    /**
     * Tag Collection
     *
     * @var ResourceModel\Tag\Collection
     */
    public $tagCollection;

    /**
     * Topic Collection
     *
     * @var ResourceModel\Topic\Collection
     */
    public $topicCollection;

    /**
     * Blog Category Collection
     *
     * @var ResourceModel\Category\Collection
     */
    public $categoryCollection;

    /**
     * Tag Collection Factory
     *
     * @var CollectionFactory
     */
    public $tagCollectionFactory;

    /**
     * Topic Collection Factory
     *
     * @var TopicCollectionFactory
     */
    public $topicCollectionFactory;

    /**
     * Blog Category Collection Factory
     *
     * @var CategoryCollectionFactory
     */
    public $categoryCollectionFactory;

    /**
     * Post Collection Factory
     *
     * @var PostCollectionFactory
     */
    public $postCollectionFactory;

    /**
     * @var array<string, mixed>|null
     */
    private $authorRecord;

    /**
     * Related Post Collection
     *
     * @var Collection
     */
    public $relatedPostCollection;

    /**
     * @var DateTime
     */
    public $dateTime;

    /**
     * @var Data
     */
    public $helperData;

    /**
     * @var ProductCollectionFactory
     */
    public $productCollectionFactory;

    /**
     * @var ProductCollection
     */
    public $productCollection;

    /**
     * @var TrafficFactory
     */
    protected $trafficFactory;

    /**
     * Post constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param DateTime $dateTime
     * @param Data $helperData
     * @param TrafficFactory $trafficFactory
     * @param CollectionFactory $tagCollectionFactory
     * @param TopicCollectionFactory $topicCollectionFactory
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param PostCollectionFactory $postCollectionFactory
     * @param ProductCollectionFactory $productCollectionFactory
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        DateTime $dateTime,
        Data $helperData,
        TrafficFactory $trafficFactory,
        CollectionFactory $tagCollectionFactory,
        TopicCollectionFactory $topicCollectionFactory,
        CategoryCollectionFactory $categoryCollectionFactory,
        PostCollectionFactory $postCollectionFactory,
        ProductCollectionFactory $productCollectionFactory,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->tagCollectionFactory      = $tagCollectionFactory;
        $this->topicCollectionFactory    = $topicCollectionFactory;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->postCollectionFactory     = $postCollectionFactory;
        $this->productCollectionFactory  = $productCollectionFactory;
        $this->helperData                = $helperData;
        $this->dateTime                  = $dateTime;
        $this->trafficFactory            = $trafficFactory;

        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(PostResource::class);
    }

    /**
     * @inheritdoc
     */
    public function afterSave()
    {
        // Only a new post needs its counter started; an existing one already has
        // a row, and updateViewTraffic() creates one anyway if it went missing.
        if ($this->isObjectNew()) {
            $this->trafficFactory->create()->getResource()->startViewCounter((int)$this->getId());
        }

        return parent::afterSave();
    }

    /**
     * @param bool $shorten
     *
     * @return mixed|string
     */
    public function getShortDescription($shorten = false)
    {
        if (!$shorten) {
            return $this->getData('short_description');
        }

        $words = explode(' ', (string)$this->getData('short_description'));

        if (count($words) <= self::SHORT_DESCRIPTION_WORDS) {
            return $this->getData('short_description');
        }

        return implode(' ', array_slice($words, 0, self::SHORT_DESCRIPTION_WORDS)) . '...';
    }

    /**
     * @param null $store
     *
     * @return string
     */
    public function getUrl($store = null)
    {
        return $this->helperData->getBlogUrl($this, Data::TYPE_POST, $store);
    }

    /**
     * Get identities
     *
     * @return array
     */
    public function getIdentities(): array
    {
        $tags = [self::CACHE_TAG];
        if ($this->getId()) {
            $tags[] = self::CACHE_TAG . '_' . $this->getId();
        }

        return $tags;
    }

    /**
     * get entity default values
     *
     * @return array
     */
    public function getDefaultValues()
    {
        $values                  = [];
        $values['in_rss']        = '0';
        $values['enabled']       = '1';
        $values['allow_comment'] = '0';
        $values['store_ids']     = '1';

        return $values;
    }

    /**
     * The post's enabled tags, each with its position on the post.
     *
     * @return ResourceModel\Tag\Collection
     */
    public function getSelectedTagsCollection()
    {
        if ($this->tagCollection === null) {
            $this->tagCollection = $this->linkedToThisPost(
                $this->tagCollectionFactory->create(),
                'smcstylus_blog_post_tag',
                'main_table.tag_id'
            );
            $this->tagCollection->getSelect()->where('main_table.enabled = 1');
        }

        return $this->tagCollection;
    }

    /**
     * @return ResourceModel\Category\Collection
     */
    public function getSelectedCategoriesCollection()
    {
        return $this->categoryCollection ??= $this->linkedToThisPost(
            $this->categoryCollectionFactory->create(),
            'smcstylus_blog_post_category',
            'main_table.category_id'
        );
    }

    /**
     * Narrows a collection to the records this post links to through a link
     * table, carrying the link's position. The post's id is bound as an
     * integer: a post not saved yet ran `post_id=` - invalid SQL - and links
     * to nothing now.
     *
     * @param \Magento\Framework\Data\Collection\AbstractDb $collection
     * @param string $linkTable
     * @param string $recordId the record's id column, as the collection's select names it
     *
     * @return \Magento\Framework\Data\Collection\AbstractDb
     */
    private function linkedToThisPost($collection, string $linkTable, string $recordId)
    {
        $idColumn = substr($recordId, strpos($recordId, '.') + 1);
        $collection->getSelect()->join(
            ['post_link' => $this->getResource()->getTable($linkTable)],
            sprintf('%s = post_link.%s', $recordId, $idColumn),
            ['position']
        )->where('post_link.post_id = ?', (int)$this->getId());

        return $collection;
    }

    /**
     * @return array
     * @throws LocalizedException
     */
    public function getCategoryIds()
    {
        return $this->getLinkedIds('category_ids', fn() => $this->_getResource()->getCategoryIds($this));
    }

    /**
     * @return array
     * @throws LocalizedException
     */
    public function getTagIds()
    {
        return $this->getLinkedIds('tag_ids', fn() => $this->_getResource()->getTagIds($this));
    }

    /**
     * @return array
     * @throws LocalizedException
     */
    public function getTopicIds()
    {
        return $this->getLinkedIds('topic_ids', fn() => $this->_getResource()->getTopicIds($this));
    }

    /**
     * @return int
     * @throws LocalizedException
     */
    public function getViewTraffic()
    {
        if (!$this->hasData('view_traffic')) {
            $traffic = $this->_getResource()->getViewTraffic($this);

            // An empty answer means the post has no counter row at all, which
            // used to read the missing first element and warn.
            $this->setData('view_traffic', $traffic[0] ?? 0);
        }

        return $this->_getData('view_traffic');
    }

    /**
     * @return int
     * @throws LocalizedException
     */
    public function getAuthorName()
    {
        if (!$this->hasData('author_name')) {
            $this->setData('author_name', $this->getAuthorRecord()['name'] ?? null);
        }

        return $this->_getData('author_name');
    }

    /**
     * @return int
     * @throws LocalizedException
     */
    public function getAuthorUrl()
    {
        if (!$this->hasData('author_url')) {
            $urlKey = $this->getAuthorRecord()['url_key'] ?? '';

            $this->setData('author_url', $this->helperData->getBlogUrl($urlKey, Data::TYPE_AUTHOR));
        }

        return $this->_getData('author_url');
    }

    /**
     * @throws Exception
     */
    public function updateViewTraffic()
    {
        $postId = (int)$this->getId();

        if (!$postId) {
            return;
        }

        $this->trafficFactory->create()->getResource()->incrementView($postId);
    }

    /**
     * Published posts related to this one, by what Related Posts Filter Type
     * names: a shared topic (the default), a shared category or a shared
     * product. Ordered by the position of that link, then newest first. Built
     * on the storefront's own post list, so a post scheduled for later is not
     * shown before it is published.
     *
     * The setting used to be read nowhere: related posts were always found by
     * topic, whichever filter was chosen.
     *
     * @return Collection|null
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function getRelatedPostsCollection()
    {
        $resource = $this->_getResource();
        [$linkTable, $linkColumn, $linkedIds] = match ((int)$this->helperData->getRelatedPostsConfig('related_filter_type')) {
            RelatedPostFilterType::BY_CATEGORIES => ['smcstylus_blog_post_category', 'category_id', $resource->getCategoryIds($this)],
            RelatedPostFilterType::BY_PRODUCTS => ['smcstylus_blog_post_product', 'entity_id', array_keys($resource->getProductsPosition($this))],
            default => ['smcstylus_blog_post_topic', 'topic_id', $resource->getTopicIds($this)],
        };
        if (!$linkedIds) {
            return null;
        }

        $collection = $this->helperData->getPostList();
        $collection->getSelect()
            ->join(
                ['link' => $resource->getTable($linkTable)],
                'main_table.post_id = link.post_id',
                ['position' => new \Zend_Db_Expr('MIN(link.position)')]
            )
            ->where("link.{$linkColumn} IN (?)", array_map('intval', $linkedIds))
            ->where('main_table.post_id != ?', (int)$this->getId())
            ->group('main_table.post_id')
            ->order('position');

        $limit = (int)$this->helperData->getPostViewPageConfig('related_post');
        if ($limit) {
            $collection->getSelect()->limit($limit);
        }

        return $collection;
    }

    /**
     * @return ProductCollection
     */
    public function getSelectedProductsCollection()
    {
        return $this->productCollection ??= $this->linkedToThisPost(
            $this->productCollectionFactory->create(),
            'smcstylus_blog_post_product',
            'e.entity_id'
        );
    }

    /**
     * @return array|mixed
     */
    public function getProductsPosition()
    {
        if (!$this->getId()) {
            return [];
        }

        if ($this->getData('products_position') === null) {
            $this->setData('products_position', $this->getResource()->getProductsPosition($this));
        }

        return $this->getData('products_position');
    }

    /**
     * The post's author row, read once however many of its fields are asked for.
     *
     * The three author getters each asked the resource separately, so a page
     * showing the name, the link and the key ran the same query three times.
     *
     * @return array<string, mixed>
     */
    private function getAuthorRecord(): array
    {
        if ($this->authorRecord === null) {
            $this->authorRecord = (array)$this->_getResource()->getAuthor($this);
        }

        return $this->authorRecord;
    }

    /**
     * A post's linked term ids, read once and kept on the model.
     *
     * @param string $key
     * @param callable $read
     *
     * @return array
     */
    private function getLinkedIds(string $key, callable $read): array
    {
        if (!$this->hasData($key)) {
            $this->setData($key, $read());
        }

        return (array)$this->_getData($key);
    }
}
