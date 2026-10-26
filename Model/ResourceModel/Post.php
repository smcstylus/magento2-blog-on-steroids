<?php
/**
 * SMCstylus_Blog – Model: Resource model for Post.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Backend\Model\Auth;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use SMCstylus\Blog\Model\ResourceModel\AbstractBlogResource;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Author;
use SMCstylus\Blog\Model\AuthorFactory;
use SMCstylus\Blog\Model\Post as PostModel;

/**
 * Class Post
 * @package SMCstylus\Blog\Model\ResourceModel
 */
class Post extends AbstractBlogResource
{
    /**
     * Date model
     *
     * @var DateTime
     */
    public $date;

    /**
     * Event Manager
     *
     * @var ManagerInterface
     */
    public $eventManager;

    /**
     * Tag relation model
     *
     * @var string
     */
    public $postTagTable;

    /**
     * Topic relation model
     *
     * @var string
     */
    public $postTopicTable;

    /**
     * Blog Category relation model
     *
     * @var string
     */
    public $postCategoryTable;

    /**
     * @var string
     */
    public $postProductTable;

    /**
     * @var Data
     */
    public $helperData;

    /**
     * @var AuthorFactory
     */
    protected $_authorFactory;

    /**
     * @var Auth
     */
    protected $_auth;

    /**
     * @var RequestInterface
     */
    protected $_request;

    /**
     * @var string
     */
    protected $postTrafficTable;

    /**
     * @var string
     */
    protected $postAuthorTable;

    /**
     * Post constructor.
     *
     * @param Context $context
     * @param DateTime $date
     * @param ManagerInterface $eventManager
     * @param Auth $auth
     * @param Data $helperData
     * @param RequestInterface $request
     * @param AuthorFactory $authorFactory
     */
    public function __construct(
        Context $context,
        DateTime $date,
        ManagerInterface $eventManager,
        Auth $auth,
        Data $helperData,
        RequestInterface $request,
        AuthorFactory $authorFactory
    ) {
        $this->date           = $date;
        $this->eventManager   = $eventManager;
        $this->_auth          = $auth;
        $this->helperData     = $helperData;
        $this->_request       = $request;
        $this->_authorFactory = $authorFactory;

        parent::__construct($context);
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('smcstylus_blog_post', 'post_id');

        // The link tables, read by the importers and widgets as well.
        $this->postTagTable      = $this->getTable('smcstylus_blog_post_tag');
        $this->postTopicTable    = $this->getTable('smcstylus_blog_post_topic');
        $this->postCategoryTable = $this->getTable('smcstylus_blog_post_category');
        $this->postProductTable  = $this->getTable('smcstylus_blog_post_product');
        $this->postTrafficTable  = $this->getTable('smcstylus_blog_post_traffic');
        $this->postAuthorTable   = $this->getTable('smcstylus_blog_author');
    }

    /**
     * before save callback
     *
     * @param AbstractModel $object
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $this->joinArrayField($object, 'store_ids');

        // Each of these is submitted as a per-store map by the SEO fieldset.
        foreach (['meta_title', 'meta_description', 'meta_keywords', 'meta_robots'] as $field) {
            $this->encodeArrayField($object, $field);
        }

        $object->setUrlKey(
            $this->helperData->generateUrlKey($this, $object, $object->getUrlKey() ?: $object->getName())
        );

        return $this;
    }

    /**
     * @param PostModel|AbstractModel $object
     * @return AbstractDb
     * @throws LocalizedException
     */
    protected function _afterSave(AbstractModel $object)
    {
        $this->saveTagRelation($object);
        $this->saveTopicRelation($object);
        $this->saveCategoryRelation($object);
        $this->saveProductRelation($object);

        // Records the signed-in administrator as an author on their first
        // post. It used to be skipped by reading the request's action name -
        // a resource model looking at the HTTP request - for the storefront's
        // "manage my posts" save. saveAuthor() already stops when there is no
        // admin session, and the storefront never carries one: the admin
        // cookie is scoped to the admin path.
        $this->saveAuthor();

        return parent::_afterSave($object);
    }

    /**
     * Clears up what belonged to a post that has been deleted for good.
     *
     * Every other table that hangs off a post - its tags, topics, categories,
     * products, traffic, likes and comments - has a foreign key that cascades.
     * `smcstylus_blog_post_history` was the one that did not, so a post's
     * revisions outlived it: they stayed in the table for good, and
     * `Controller\Post\Preview` would load one and try to render a post that
     * was no longer there.
     *
     * This fires on deletion, not on a trip to the bin. Moving a post to the
     * bin is a save that stamps `trashed_at`; the row stays, and so must its
     * revisions, or restoring a post would bring it back with its history
     * thrown away. Only `Delete` and `Empty Bin` reach here.
     *
     * @param PostModel|AbstractModel $object
     * @return AbstractDb
     */
    protected function _afterDelete(AbstractModel $object)
    {
        $postId = (int)$object->getId();

        if ($postId) {
            $this->getConnection()->delete(
                $this->getTable('smcstylus_blog_post_history'),
                ['post_id = ?' => $postId]
            );
        }

        return parent::_afterDelete($object);
    }

    /**
     * The products a post links to, however the caller expressed them.
     *
     * The admin grid sends `[productId => ['position' => n]]`, while
     * `getProductsPosition()` answers `[productId => n]` - and that is what an
     * export writes. Feeding an export back in therefore reached
     * `$settings['position']` on a string and stopped the import with a
     * TypeError, which is to say a post with a linked product could not be
     * restored from its own backup.
     *
     * @param mixed $products null means the caller said nothing about products
     *
     * @return array|null
     */
    private function normaliseProductPositions($products)
    {
        if (!is_array($products)) {
            return $products;
        }

        $normalised = [];

        foreach ($products as $productId => $settings) {
            $normalised[$productId] = is_array($settings) ? $settings : ['position' => $settings];
        }

        return $normalised;
    }

    /**
     * @param PostModel $post
     *
     * @return $this
     */
    public function saveTagRelation(PostModel $post)
    {
        $this->saveTermLinks($post, 'tag', $this->postTagTable, $post->getTagsIds(), $post->getTagIds());

        return $this;
    }

    /**
     * @param PostModel $post
     *
     * @return $this
     */
    public function saveTopicRelation(PostModel $post)
    {
        $this->saveTermLinks($post, 'topic', $this->postTopicTable, $post->getTopicsIds(), $post->getTopicIds());

        return $this;
    }

    /**
     * @param PostModel $post
     *
     * @return $this
     */
    public function saveCategoryRelation(PostModel $post)
    {
        $this->saveTermLinks($post, 'category', $this->postCategoryTable, $post->getCategoriesIds(), $post->getCategoryIds());

        return $this;
    }

    /**
     * Brings a post's links to one kind of term in line with the ids the form
     * sent. Null means the form said nothing about that kind, and its links
     * stay as they are. A new link gets position 1; a kept one keeps its own.
     *
     * The change event and `affected_<kind>_ids` carry the ids that changed.
     * They carried the positions those ids had in the submitted list.
     *
     * @param PostModel $post
     * @param string $kind tag, topic or category
     * @param string $table
     * @param array|string|null $wanted
     * @param array $current
     */
    private function saveTermLinks(PostModel $post, string $kind, string $table, $wanted, array $current): void
    {
        $post->setData("is_changed_{$kind}_list", false);
        if ($wanted === null) {
            return;
        }

        $ids = static fn($list): array => array_values(array_unique(array_filter(array_map('intval', (array)$list))));
        $wanted = $ids($wanted);
        $current = $ids($current);
        $added = array_values(array_diff($wanted, $current));
        $removed = array_values(array_diff($current, $wanted));
        if (!$added && !$removed) {
            return;
        }

        $postId = (int)$post->getId();
        $column = "{$kind}_id";
        $connection = $this->getConnection();
        if ($removed) {
            $connection->delete($table, ["{$column} IN (?)" => $removed, 'post_id = ?' => $postId]);
        }
        if ($added) {
            $connection->insertMultiple($table, array_map(
                static fn(int $id): array => ['post_id' => $postId, $column => $id, 'position' => 1],
                $added
            ));
        }

        $changed = array_merge($added, $removed);
        $plural = ['tag' => 'tags', 'topic' => 'topics', 'category' => 'categories'][$kind];
        $this->eventManager->dispatch(
            "smcstylus_blog_post_change_{$plural}",
            ['post' => $post, "{$kind}_ids" => $changed]
        );
        $post->setData("is_changed_{$kind}_list", true);
        $post->setData("affected_{$kind}_ids", $changed);
    }

    /**
     * @param PostModel $post
     *
     * @return array
     */
    public function getCategoryIds(PostModel $post)
    {
        return $this->postLinkedColumn($this->postCategoryTable, 'category_id', $post);
    }

    /**
     * @param PostModel $post
     *
     * @return array
     */
    public function getTagIds(PostModel $post)
    {
        return $this->postLinkedColumn($this->postTagTable, 'tag_id', $post);
    }

    /**
     * @param PostModel $post
     *
     * @return array
     */
    public function getTopicIds(PostModel $post)
    {
        return $this->postLinkedColumn($this->postTopicTable, 'topic_id', $post);
    }

    /**
     * @param PostModel $post
     * @return array
     */
    public function getAuthor(PostModel $post)
    {
        $connection = $this->getConnection();

        return $connection->fetchRow(
            $connection->select()
                ->from($this->postAuthorTable, '*')
                ->where('user_id = ?', (int)$post->getAuthorId())
        );
    }

    /**
     * @param PostModel $post
     *
     * @return array
     */
    public function getViewTraffic(PostModel $post)
    {
        return $this->postLinkedColumn($this->postTrafficTable, 'view_count', $post);
    }

    /**
     * @param PostModel $post
     *
     * @return $this
     */
    public function saveProductRelation(PostModel $post)
    {
        $post->setIsChangedProductList(false);
        $id          = $post->getId();
        $products    = $this->normaliseProductPositions($post->getProductsData());
        $oldProducts = $this->getProductsPosition($post);

        if (is_array($products)) {
            $insert  = array_diff_key($products, $oldProducts);
            $delete  = array_diff_key($oldProducts, $products);
            $update  = array_intersect_key($products, $oldProducts);
            $_update = [];
            foreach ($update as $key => $settings) {
                if (isset($oldProducts[$key]) && $oldProducts[$key] != $settings['position']) {
                    $_update[$key] = $settings;
                }
            }
            $update = $_update;
        }
        $adapter = $this->getConnection();
        if ($products === null && $this->_request->getActionName() === 'save') {
            foreach (array_keys($oldProducts) as $value) {
                $condition = ['entity_id =?' => (int) $value, 'post_id=?' => (int) $id];
                $adapter->delete($this->postProductTable, $condition);
            }

            return $this;
        }
        if (!empty($delete)) {
            foreach (array_keys($delete) as $value) {
                $condition = ['entity_id =?' => (int) $value, 'post_id=?' => (int) $id];
                $adapter->delete($this->postProductTable, $condition);
            }
        }
        if (!empty($insert)) {
            $data = [];
            foreach ($insert as $entityId => $position) {
                $data[] = [
                    'post_id'   => (int) $id,
                    'entity_id' => (int) $entityId,
                    'position'  => (int) $position['position']
                ];
            }
            $adapter->insertMultiple($this->postProductTable, $data);
        }
        if (!empty($update)) {
            foreach ($update as $entityId => $position) {
                $where = ['post_id = ?' => (int) $id, 'entity_id = ?' => (int) $entityId];
                $bind  = ['position' => (int) $position['position']];
                $adapter->update($this->postProductTable, $bind, $where);
            }
        }
        if (!empty($insert) || !empty($delete)) {
            $entityIds = array_unique(array_merge(array_keys($insert), array_keys($delete)));
            $this->eventManager->dispatch(
                'smcstylus_blog_post_change_products',
                ['post' => $post, 'entity_ids' => $entityIds]
            );
        }
        if (!empty($insert) || !empty($update) || !empty($delete)) {
            $post->setIsChangedProductList(true);
            $entityIds = array_keys($insert + $delete + $update);
            $post->setAffectedEntityIds($entityIds);
        }

        return $this;
    }

    /**
     * @param PostModel $post
     *
     * @return array
     */
    public function getProductsPosition(PostModel $post)
    {
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from($this->postProductTable, ['entity_id', 'position'])
            ->where('post_id = :post_id');

        return $connection->fetchPairs($select, ['post_id' => (int)$post->getId()]);
    }

    /**
     * Save the post author when creating post
     */
    public function saveAuthor()
    {
        $currentUser = $this->_auth->getUser();

        if (!$currentUser) {
            return;
        }

        $author = $this->_authorFactory->create()->load($currentUser->getId());

        if ($author->getId()) {
            return;
        }

        // First post by this administrator: they become an author under their
        // own id, so the post has someone to belong to.
        $author->setId($currentUser->getId())
            ->setName($currentUser->getName())
            ->save();
    }

    /**
     * @param string $importType
     *
     * @return int
     * @throws LocalizedException
     */

    /**
     * One column of a table that joins to a post.
     *
     * The relationships, the topic and tag lists and the view counter are all
     * read the same way: a single column from a table keyed by post_id.
     *
     * @param string $table
     * @param string $column
     * @param PostModel $post
     *
     * @return array
     */
    private function postLinkedColumn($table, $column, PostModel $post)
    {
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from($table, $column)
            ->where('post_id = ?', (int)$post->getId());

        return $connection->fetchCol($select);
    }

    public function deleteImportItems($importType)
    {
        $adapter = $this->getConnection();

        return $adapter->delete($this->getMainTable(), $adapter->quoteInto('`import_source` LIKE ?', $importType . '%'));
    }
}
