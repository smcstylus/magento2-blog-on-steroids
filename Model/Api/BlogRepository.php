<?php
/**
 * SMCstylus_Blog – Model: Data model for BlogRepository.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use Exception;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Magento\Sales\Model\ResourceModel\Collection\AbstractCollection as SalesAbstractCollection;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Api\Data\AuthorInterface;
use SMCstylus\Blog\Api\Data\CategoryInterface;
use SMCstylus\Blog\Api\Data\PostInterface;
use SMCstylus\Blog\Api\Data\TagInterface;
use SMCstylus\Blog\Api\Data\TopicInterface;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Category as CategoryModel;
use SMCstylus\Blog\Model\CommentFactory;
use SMCstylus\Blog\Model\Config\General;
use SMCstylus\Blog\Model\Config\Sidebar;
use SMCstylus\Blog\Model\Config\Seo;
use SMCstylus\Blog\Model\BlogConfig;
use SMCstylus\Blog\Model\MonthlyArchive;
use SMCstylus\Blog\Block\MonthlyArchive\Widget as MonthlyWidget;
use SMCstylus\Blog\Model\PostLikeFactory;

/**
 * Class BlogRepository
 * @package SMCstylus\Blog\Model\Api
 */
class BlogRepository
{

    /**
     * What the API stores when the caller says nothing.
     */
    public const DEFAULT_META_ROBOTS = 'INDEX,FOLLOW';

    /**
     * The fields a created post is given when it arrives without them.
     */
    private const POST_DEFAULTS = [
        'enabled'       => 0,
        'allow_comment' => 0,
        'store_ids'     => 0,
        'in_rss'        => 0,
        'meta_robots'   => self::DEFAULT_META_ROBOTS,
        'layout'        => 'empty'
    ];

    /**
     * The list keys `Api\Data\PostInterface` exposes, against the ones the
     * resource reads the desired list from.
     */
    private const POST_TERM_INPUTS = [
        'category_ids' => 'categories_ids',
        'tag_ids'      => 'tags_ids',
        'topic_ids'    => 'topics_ids'
    ];

    /**
     * The lists a post may name, and the column each one points at.
     */
    private const POST_LINKS = [
        'categories_ids' => [Data::TYPE_CATEGORY, 'category_id'],
        'tags_ids'       => [Data::TYPE_TAG, 'tag_id'],
        'topics_ids'     => [Data::TYPE_TOPIC, 'topic_id']
    ];
    /**
     * @var Data
     */
    protected $_helperData;

    /**
     * @var DateTime
     */
    protected $date;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @var CollectionProcessorInterface
     */
    protected $collectionProcessor;

    /**
     * @var CommentFactory
     */
    protected $_commentFactory;

    /**
     * @var PostLikeFactory
     */
    protected $_likeFactory;

    /**
     * @var RequestInterface
     */
    protected $_request;

    /**
     * @var BlogConfig
     */
    protected $blogConfig;

    /**
     * @var MonthlyWidget
     */
    protected $monthlyWidget;

    /**
     * BlogRepository constructor.
     *
     * @param Data $helperData
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     * @param CollectionProcessorInterface $collectionProcessor
     * @param CommentFactory $commentFactory
     * @param PostLikeFactory $likeFactory
     * @param RequestInterface $request
     * @param BlogConfig $blogConfig
     * @param MonthlyWidget $monthlyWidget
     * @param DateTime $date
     */
    public function __construct(
        Data $helperData,
        CustomerRepositoryInterface $customerRepositoryInterface,
        CollectionProcessorInterface $collectionProcessor,
        CommentFactory $commentFactory,
        PostLikeFactory $likeFactory,
        RequestInterface $request,
        BlogConfig $blogConfig,
        MonthlyWidget $monthlyWidget,
        DateTime $date
    ) {
        $this->_request                     = $request;
        $this->_helperData                  = $helperData;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->date                         = $date;
        $this->_commentFactory              = $commentFactory;
        $this->_likeFactory                 = $likeFactory;
        $this->collectionProcessor          = $collectionProcessor;
        $this->blogConfig                   = $blogConfig;
        $this->monthlyWidget                = $monthlyWidget;
    }

    /**
     * @inheritDoc
     */
    public function getAllPost()
    {
        return $this->getAllItem($this->collectionOf());
    }

    /**
     * @inheritDoc
     */
    public function getMonthlyArchive()
    {
        $counts = $this->monthlyWidget->getDateArrayCount();
        $months = $this->monthlyWidget->getDateArrayUnique();
        $labels = $this->monthlyWidget->getDateLabel();
        $total = (int)$this->monthlyWidget->getDateCount();

        $archive = [];

        for ($index = 0; $index < $total; $index++) {
            $entry = new MonthlyArchive();
            $entry->setLabel($labels[$index]);
            $entry->setPostCount((int)$counts[$index]);
            $entry->setLink($this->monthlyArchiveLink($months[$index]));

            $archive[] = $entry;
        }

        return $archive;
    }

    /**
     * @param string $monthly
     * @param string $year
     *
     * @return PostInterface[]
     * @throws NoSuchEntityException
     */
    public function getPostMonthlyArchive($monthly, $year)
    {
        $month = $year . '-' . $monthly;

        return $this->_helperData->getPostCollection(Data::TYPE_MONTHLY, $month)->getItems();
    }

    /**
     * @inheritDoc
     */
    public function getPostView($postId)
    {
        $post = $this->recordOf(null, $postId);
        $post->updateViewTraffic();

        return $post;
    }

    /**
     * @inheritDoc
     */
    public function getPostViewByAuthorName($authorName)
    {
        $author = $this->_helperData->getFactoryByType('author')->create()
            ->getAuthorByName($authorName);

        return $this->postsOfAuthor($author->getId());
    }

    /**
     * @inheritDoc
     */
    public function getPostViewByAuthorId($authorId)
    {
        return $this->postsOfAuthor($authorId);
    }

    /**
     * @inheritDoc
     */
    public function getPostComment($postId)
    {
        return $this->commentCollection()->addFieldToFilter('post_id', $postId)->getItems();
    }

    /**
     * @inheritDoc
     */
    public function getAllComment()
    {
        return $this->getAllItem($this->commentCollection());
    }

    /**
     * @inheritDoc
     */
    public function getCommentView($commentId)
    {
        return $this->_commentFactory->create()->load($commentId);
    }

    /**
     * @inheritDoc
     */
    public function getCommentList(SearchCriteriaInterface $searchCriteria)
    {
        return $this->getListEntity($this->commentCollection(), $searchCriteria);
    }

    /**
     * @inheritDoc
     */
    public function getPostByTagName($tagName)
    {
        $tag = $this->collectionOf('tag')
            ->addFieldToFilter('name', $tagName)
            ->getFirstItem();

        return $tag->getSelectedPostsCollection()->getItems();
    }

    /**
     * @inheritDoc
     */
    public function getProductByPost($postId)
    {
        return $this->recordOf(null, $postId)->getSelectedProductsCollection()->getItems();
    }

    /**
     * @inheritDoc
     */
    public function getPostRelated($postId)
    {
        // Asked once: building the related collection is not free.
        $related = $this->recordOf(null, $postId)->getRelatedPostsCollection();

        return $related ? $related->getItems() : [];
    }

    /**
     * @inheritDoc
     */
    public function addCommentInPost($postId, $commentData)
    {
        $commentData->addData([
            'post_id'    => $postId,
            'parent_id'  => 0,
            'created_at' => $this->date->date()
        ]);

        $comment = $this->_commentFactory->create();
        $comment->setData($commentData->getData())->save();

        return $comment;
    }

    /**
     * @inheritDoc
     */
    public function getPostLike($postId)
    {
        $likes = $this->_likeFactory->create()->getCollection();

        return $likes->addFieldToFilter('post_id', $postId)->count();
    }

    /**
     * @inheritDoc
     */
    public function getPostList(SearchCriteriaInterface $searchCriteria)
    {
        return $this->getListEntity($this->_helperData->getPostCollection(), $searchCriteria);
    }

    /**
     * @param PostInterface $post
     *
     * @return PostInterface
     */
    public function createPost($post)
    {
        $this->acceptTermLists($post);

        $data = $post->getData();

        if (!$this->checkPostData($data)) {
            // It used to return the post unsaved: a caller got a success, an
            // entity with no id, and no word about what was wrong.
            throw new InputException(
                __(
                    'A post needs a name and an author that exists, and every category, tag and topic it names must exist.'
                )
            );
        }

        $this->prepareData($data);

        $post->addData($data);
        $post->save();

        return $post;
    }

    /**
     * @param string $postId
     *
     * @return string|null
     * @throws Exception
     */
    public function deletePost($postId)
    {
        return $this->deleteEntity(Data::TYPE_POST, $postId);
    }

    /**
     * @inheritDoc
     */
    public function updatePost($postId, $post)
    {
        $this->acceptTermLists($post);

        // The same check createPost makes. Accepting these lists on update
        // without it would let a caller name a category that does not exist,
        // and the link table's foreign key would refuse the row with a SQL
        // error rather than a sentence.
        if (!$this->termListsExist($post->getData())) {
            throw new InputException(
                __('Every category, tag and topic a post names must exist.')
            );
        }

        return $this->updateEntity(Data::TYPE_POST, $postId, $post, 'Post');
    }

    /**
     * @inheritDoc
     */
    public function getAllTag()
    {
        return $this->getAllItem($this->collectionOf('tag'));
    }

    /**
     * @inheritDoc
     */
    public function getTagList(SearchCriteriaInterface $searchCriteria)
    {
        return $this->getListEntity($this->collectionOf('tag'), $searchCriteria);
    }

    /**
     * @inheritDoc
     */
    public function getTagView($tagId)
    {
        return $this->recordOf('tag', $tagId);
    }

    /**
     * @param TagInterface $tag
     *
     * @return TagInterface
     */
    public function createTag($tag)
    {
        if (!$this->hasName($tag)) {
            return $tag;
        }

        $this->applyCreateDefaults($tag);
        $tag->save();

        return $tag;
    }

    /**
     * @param string $tagId
     *
     * @return bool|string
     * @throws Exception
     */
    public function deleteTag($tagId)
    {
        return $this->deleteEntity(Data::TYPE_TAG, $tagId);
    }

    /**
     * @inheritDoc
     */
    public function updateTag($tagId, $tag)
    {
        return $this->updateEntity(Data::TYPE_TAG, $tagId, $tag, 'Tag');
    }

    /**
     * @inheritDoc
     */
    public function getAllTopic()
    {
        return $this->getAllItem($this->collectionOf('topic'));
    }

    /**
     * @inheritDoc
     */
    public function getTopicView($topicId)
    {
        return $this->recordOf('topic', $topicId);
    }

    /**
     * @inheritDoc
     */
    public function getTopicList(SearchCriteriaInterface $searchCriteria)
    {
        return $this->getListEntity($this->collectionOf('topic'), $searchCriteria);
    }

    /**
     * @inheritDoc
     */
    public function getPostsByTopic($topicId)
    {
        return $this->recordOf('topic', $topicId)->getSelectedPostsCollection()->getItems();
    }

    /**
     * @param TopicInterface $topic
     *
     * @return TopicInterface
     */
    public function createTopic($topic)
    {
        if (!$this->hasName($topic)) {
            return $topic;
        }

        $this->applyCreateDefaults($topic);
        $topic->save();

        return $topic;
    }

    /**
     * @param string $topicId
     *
     * @return bool|string
     * @throws Exception
     */
    public function deleteTopic($topicId)
    {
        return $this->deleteEntity(Data::TYPE_TOPIC, $topicId);
    }

    /**
     * @inheritDoc
     */
    public function updateTopic($topicId, $topic)
    {
        return $this->updateEntity(Data::TYPE_TOPIC, $topicId, $topic, 'Topic');
    }

    /**
     * @inheritDoc
     */
    public function getCategoryList(SearchCriteriaInterface $searchCriteria)
    {
        return $this->getListEntity($this->collectionOf('category'), $searchCriteria);
    }

    /**
     * @inheritDoc
     */
    public function getAllCategory()
    {
        return $this->getAllItem($this->collectionOf('category'));
    }

    /**
     * @inheritDoc
     */
    public function getPostsByCategoryId($categoryId)
    {
        return $this->recordOf('category', $categoryId)
            ->getSelectedPostsCollection()
            ->getItems();
    }

    /**
     * @inheritDoc
     */
    public function getPostsByCategory($categoryKey)
    {
        $category = $this->collectionOf('category')
            ->addFieldToFilter('url_key', $categoryKey)
            ->getFirstItem();

        return $category->getSelectedPostsCollection()->getItems();
    }

    /**
     * @inheritDoc
     */
    public function getCategoriesByPostId($postId)
    {
        return $this->recordOf(null, $postId)->getSelectedCategoriesCollection()->getItems();
    }

    /**
     * @inheritDoc
     */
    public function getCategoryView($categoryId)
    {
        return $this->recordOf('category', $categoryId);
    }

    /**
     * @param CategoryInterface $category
     *
     * @return CategoryInterface
     */
    public function createCategory($category)
    {
        if (!$this->hasName($category)) {
            return $category;
        }

        $this->applyCreateDefaults($category);

        $parent = $this->_helperData->getFactoryByType(Data::TYPE_CATEGORY)->create()
            ->load($category->getParentId() ?: CategoryModel::ROOT_CATEGORY_ID);

        if (!$parent->getId()) {
            throw new NoSuchEntityException(
                __('The "%1" Category doesn\'t exist.', $category->getParentId())
            );
        }

        // The resource finishes the path with the new id, but it needs the
        // parent's to start from. Without it the save reached
        // explode('/', null) and every API category creation ended in a 500.
        $category->setParentId($parent->getId());
        $category->setPath($parent->getPath());

        $category->save();

        return $category;
    }

    /**
     * @param string $categoryId
     *
     * @return bool|string
     * @throws Exception
     */
    public function deleteCategory($categoryId)
    {
        return $this->deleteEntity(Data::TYPE_CATEGORY, $categoryId);
    }

    /**
     * @inheritDoc
     */
    public function updateCategory($categoryId, $category)
    {
        return $this->updateEntity(Data::TYPE_CATEGORY, $categoryId, $category, 'Category');
    }

    /**
     * @return DataObject[]
     */
    public function getAuthorList()
    {
        return $this->collectionOf('author')->getItems();
    }

    /**
     * @param AuthorInterface $author
     *
     * @return AuthorInterface
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function createAuthor($author)
    {
        if ($author->getCustomerId()) {
            try {
                $this->_customerRepositoryInterface->getById($author->getCustomerId());
            } catch (NoSuchEntityException $e) {
                // getById() throws rather than answering falsely, so the test
                // on its return value could never fire.
                throw new NoSuchEntityException(
                    __('There is no customer "%1" to make an author of.', $author->getCustomerId()),
                    $e
                );
            }

            $already = $this->_helperData->getFactoryByType(Data::TYPE_AUTHOR)->create()->getCollection()
                ->addFieldToFilter('customer_id', $author->getCustomerId());

            if ($already->getSize()) {
                // It used to answer null, which the web API cannot return for a
                // declared author.
                throw new AlreadyExistsException(__('That customer is already an author.'));
            }
        }

        if (!$this->hasName($author)) {
            return $author;
        }

        $author->setType((int)$author->getType());
        $author->setStatus((int)$author->getStatus());

        if (!$author->getCreatedAt()) {
            $author->setCreatedAt($this->date->date());
        }

        $author->save();

        return $author;
    }

    /**
     * @param string $authorId
     *
     * @return bool|string
     * @throws Exception
     */
    public function deleteAuthor($authorId)
    {
        return $this->deleteEntity(Data::TYPE_AUTHOR, $authorId);
    }

    /**
     * @inheritDoc
     */
    public function updateAuthor($authorId, $author)
    {
        return $this->updateEntity(Data::TYPE_AUTHOR, $authorId, $author, 'Author');
    }

    /**
     * @inheritDoc
     */
    public function getConfig()
    {
        if (!$this->_helperData->isEnabled()) {
            throw new InputException(__('Module Blog is disabled'));
        }

        $config = (array)$this->_helperData->getConfigValue(Data::CONFIG_MODULE_PATH);
        $read = static function (string $path) use ($config) {
            $value = $config;
            foreach (explode('/', $path) as $key) {
                if (!is_array($value) || !array_key_exists($key, $value)) {
                    return null;
                }
                $value = $value[$key];
            }

            return $value;
        };

        $general = (new General())
            ->setBlogName($read('display/name'))
            ->setIsLinkInMenu($read('display/toplinks'))
            ->setIsDisplayAuthor($read('post_view_content/post_view/display_author'))
            ->setBlogMode($read('display/display_style'))
            ->setBlogColor($read('display/font_color'));

        // Recent from the recent setting, most viewed from the most-viewed one.
        // They were crossed over, which nobody saw while both stood at 5.
        $sidebar = (new Sidebar())
            ->setNumberRecent($read('sidebar/recent_post/number_recent_posts'))
            ->setNumberMostView($read('sidebar/recent_post/number_mostview_posts'));

        // The blog has no SEO settings of its own; each post, category, tag and
        // topic carries its meta fields. The section stays in the answer, empty.
        $seo = new Seo();

        return $this->blogConfig->setGeneral($general)->setSidebar($sidebar)->setSeo($seo);
    }

    /**
     * @param array $data
     */

    /**
     * The collection for one blog entity type, or for posts when none is named.
     *
     * @param string|null $type
     *
     * @return \Magento\Framework\Data\Collection\AbstractDb
     */
    private function collectionOf($type = null)
    {
        return $this->_helperData->getFactoryByType($type)->create()->getCollection();
    }

    /**
     * One record of a blog entity type, loaded by id.
     *
     * @param string|null $type
     * @param mixed $recordId
     *
     * @return \Magento\Framework\Model\AbstractModel
     */
    private function recordOf($type, $recordId)
    {
        return $this->_helperData->getFactoryByType($type)->create()->load($recordId);
    }

    /**
     * Comments have no entry in the helper's type map, so they are reached
     * through their own factory.
     *
     * @return \Magento\Framework\Data\Collection\AbstractDb
     */
    private function commentCollection()
    {
        return $this->_commentFactory->create()->getCollection();
    }

    /**
     * Every post written by one author.
     *
     * @param mixed $authorId
     *
     * @return array
     */
    private function postsOfAuthor($authorId)
    {
        return $this->collectionOf()->addFieldToFilter('author_id', $authorId)->getItems();
    }

    /**
     * The blog URL for one month of the archive.
     *
     * @param mixed $monthTimestamp
     *
     * @return string
     */
    private function monthlyArchiveLink($monthTimestamp)
    {
        return $this->_helperData->getBlogUrl(
            date('Y-m', $this->date->timestamp($monthTimestamp)),
            Data::TYPE_MONTHLY
        );
    }

    protected function prepareData(&$data)
    {
        foreach (self::POST_TERM_INPUTS as $list) {
            if (!empty($data[$list])) {
                $data[$list] = $this->termIdsFrom($data[$list]);
            }
        }

        foreach (self::POST_DEFAULTS as $field => $default) {
            if (empty($data[$field])) {
                $data[$field] = $default;
            }
        }

        $data['created_at'] = $this->date->date();

        if (empty($data['publish_date'])) {
            $data['publish_date'] = $data['created_at'];
        }
    }

    /**
     * @param array $data
     *
     * @return bool
     */
    protected function checkPostData($data)
    {
        if (empty($data['name']) || empty($data['author_id']) || !$this->checkAuthor($data['author_id'])) {
            return false;
        }

        return $this->termListsExist($data);
    }

    /**
     * @param string $authorId
     *
     * @return bool
     */
    protected function checkAuthor($authorId)
    {
        // The author table is keyed by user_id; a post's author_id names it.
        $authors = $this->_helperData->getFactoryByType(Data::TYPE_AUTHOR)->create()->getCollection()
            ->addFieldToFilter('user_id', $authorId);

        return (int)$authors->getSize() > 0;
    }

    /**
     * @param SalesAbstractCollection|AbstractCollection $searchResult
     * @param SearchCriteriaInterface $searchCriteria
     *
     * @return mixed
     */
    protected function getListEntity($searchResult, $searchCriteria)
    {
        // The processor applies the criteria's filters, sorting and paging to
        // the collection; the criteria itself then travels back with it.
        $this->collectionProcessor->process($searchCriteria, $searchResult);

        return $searchResult->setSearchCriteria($searchCriteria);
    }

    /**
     * @param AbstractCollection $collection
     *
     * @return mixed
     */
    protected function getAllItem($collection)
    {
        // Paging comes straight from the request, so it is cast before it
        // reaches the query rather than trusted as it arrives.
        $collection->getSelect()->limitPage(
            (int)$this->_request->getParam('page', 1),
            (int)$this->_request->getParam('limit', 10)
        );

        return $collection->getItems();
    }

    /**
     * Whether an entity carries a name worth storing.
     *
     * @param DataObject $entity
     *
     * @return bool
     */
    private function hasName($entity)
    {
        return trim((string)$entity->getName()) !== '';
    }

    /**
     * The defaults every created tag, topic and category gets.
     *
     * @param DataObject $entity
     *
     * @return void
     */
    private function applyCreateDefaults($entity)
    {
        if (!$entity->getStoreIds()) {
            $entity->setStoreIds(0);
        }
        if (!$entity->getEnabled()) {
            $entity->setEnabled(1);
        }
        if (!$entity->getCreatedAt()) {
            $entity->setCreatedAt($this->date->date());
        }
        if (!$entity->getMetaRobots()) {
            $entity->setMetaRobots(self::DEFAULT_META_ROBOTS);
        }
    }

    /**
     * The one shape every entity's update takes.
     *
     * @param string|null $type
     * @param mixed $entityId
     * @param DataObject $entity
     * @param string $label
     *
     * @return DataObject
     * @throws InputException
     * @throws NoSuchEntityException
     */
    private function updateEntity($type, $entityId, $entity, $label)
    {
        if (empty($entityId)) {
            throw new InputException(__('Invalid %1 id %2', strtolower($label), $entityId));
        }

        $stored = $this->_helperData->getFactoryByType($type)->create()->load($entityId);

        if (!$stored->getId()) {
            throw new NoSuchEntityException(__('The "%1" %2 doesn\'t exist.', $entityId, $label));
        }

        return $stored->addData($entity->getData())->save();
    }

    /**
     * The one shape every entity's delete takes.
     *
     * @param string|null $type
     * @param mixed $entityId
     *
     * @return bool
     */
    private function deleteEntity($type, $entityId)
    {
        $stored = $this->_helperData->getFactoryByType($type)->create()->load($entityId);

        // A model loaded from an id nothing uses is still an object, so testing
        // the model itself was always true: every delete reported a success for
        // a record that had never been there, and deleted nothing.
        if (!$stored->getId()) {
            return false;
        }

        $stored->delete();

        return true;
    }

    /**
     * Lets a caller name the lists a post belongs to.
     *
     * `Api\Data\PostInterface` exposes `category_ids` and its siblings, but the
     * resource reads the list it should save from the plural `categories_ids`
     * and treats the singular one as what is already stored. A caller over REST
     * therefore could not attach a category at all: the only key the interface
     * accepts was read as the old list, the new one was always absent, and
     * sending the plural name was refused outright because the interface has no
     * accessor for it.
     *
     * The exposed key is removed once translated, so the stored list is read
     * back from the link table and the difference is taken against the right
     * thing.
     *
     * @param DataObject $post
     *
     * @return void
     */
    private function acceptTermLists($post)
    {
        foreach (self::POST_TERM_INPUTS as $exposed => $internal) {
            if (!$post->hasData($exposed)) {
                continue;
            }

            if (!$post->hasData($internal)) {
                $post->setData($internal, $post->getData($exposed));
            }

            $post->unsetData($exposed);
        }
    }


    /**
     * Whether every category, tag and topic a post names actually exists.
     *
     * One query per kind, asking for all its ids at once. Each id used to add
     * another filter to the same collection, so naming two categories asked
     * for a record that was both of them: no post with more than one category,
     * tag or topic could ever be created.
     *
     * @param array $data
     *
     * @return bool
     */
    private function termListsExist(array $data)
    {
        foreach (self::POST_LINKS as $field => $link) {
            if (empty($data[$field])) {
                continue;
            }

            [$type, $column] = $link;
            $ids = $this->termIdsFrom($data[$field]);

            if (!$ids) {
                continue;
            }

            $found = $this->_helperData->getFactoryByType($type)->create()->getCollection()
                ->addFieldToFilter($column, ['in' => $ids]);

            if ((int)$found->getSize() !== count($ids)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The ids in a list, however the caller expressed it.
     *
     * The interface's setters take an array; the admin form sends a comma
     * separated string.
     *
     * @param mixed $value
     *
     * @return array
     */
    private function termIdsFrom($value)
    {
        $ids = is_array($value) ? $value : explode(',', (string)$value);

        return array_values(
            array_unique(array_filter(array_map('trim', array_map('strval', $ids)), 'strlen'))
        );
    }
}
