<?php
/**
 * SMCstylus_Blog – Model: Resource model for Tree.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel\Category;

use Exception;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\Tree\Dbp;
use Magento\Framework\Data\Tree\Node;
use Magento\Framework\DB\Select;
use Magento\Framework\Event\ManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Model\ResourceModel\Category;
use SMCstylus\Blog\Model\Category as CategoryModel;

/**
 * Class Tree
 * @package SMCstylus\Blog\Model\ResourceModel\Category
 */
class Tree extends Dbp
{
    /**
     * ID field
     *
     * @var string
     */
    const ID_FIELD = 'id';
    /**
     * Path field
     *
     * @var string
     */
    const PATH_FIELD = 'path';
    /**
     * Order field
     *
     * @var string
     */
    const ORDER_FIELD = 'order';
    /**
     * Level field
     *
     * @var string
     */
    const LEVEL_FIELD = 'level';

    /**
     * Dispatched when the tree first needs its inactive categories.
     */
    const INACTIVE_IDS_EVENT = 'smcstylus_blog_category_tree_init_inactive_category_ids';

    /**
     * Event manager
     *
     * @var ManagerInterface
     */
    public $eventManager;

    /**
     * Collection factory
     *
     * @var CollectionFactory
     */
    public $collectionFactory;

    /**
     * Blog Category Resource instance
     *
     * @var Category
     */
    public $categoryResource;

    /**
     * Cache instance
     *
     * @var CacheInterface
     */
    public $cache;

    /**
     * Store Manager instance
     *
     * @var StoreManagerInterface
     */
    public $storeManager;

    /**
     * App resource
     *
     * @var ResourceConnection
     */
    public $coreResource;

    /**
     * Blog Category Collection
     *
     * @var Collection
     */
    public $collection;

    /**
     * Inactive Blog Category Ids
     *
     * @var array
     */
    public $inactiveCategoryIds;

    /**
     * Tree constructor.
     *
     * @param ManagerInterface $eventManager
     * @param CollectionFactory $collectionFactory
     * @param Category $categoryResource
     * @param CacheInterface $cache
     * @param StoreManagerInterface $storeManager
     * @param ResourceConnection $coreResource
     *
     * @throws Exception
     */
    public function __construct(
        ManagerInterface $eventManager,
        CollectionFactory $collectionFactory,
        Category $categoryResource,
        CacheInterface $cache,
        StoreManagerInterface $storeManager,
        ResourceConnection $coreResource,
        private readonly \SMCstylus\Blog\Model\CategoryFactory $categoryFactory
    ) {
        $this->eventManager      = $eventManager;
        $this->collectionFactory = $collectionFactory;
        $this->categoryResource  = $categoryResource;
        $this->cache             = $cache;
        $this->storeManager      = $storeManager;
        $this->coreResource      = $coreResource;

        parent::__construct(
            $coreResource->getConnection('smcstylus_blog_write'),
            $coreResource->getTableName('smcstylus_blog_category'),
            [
                Dbp::ID_FIELD    => 'category_id',
                Dbp::PATH_FIELD  => 'path',
                Dbp::ORDER_FIELD => 'position',
                Dbp::LEVEL_FIELD => 'level'
            ]
        );
    }

    /**
     * Add data to collection
     *
     * @param null $collection
     * @param bool $sorted
     * @param array $exclude
     * @param bool $toLoad
     * @param bool $onlyActive
     *
     * @return $this
     */
    public function addCollectionData(
        $collection = null,
        $sorted = false,
        $exclude = [],
        $toLoad = true,
        $onlyActive = false
    ) {
        if ($collection === null) {
            $collection = $this->getCollection($sorted);
        } else {
            $this->setCollection($collection);
        }

        $exclude = is_array($exclude) ? $exclude : [$exclude];

        $wanted = [];

        foreach ($this->getNodes() as $node) {
            if (!in_array($node->getId(), $exclude)) {
                $wanted[] = $node->getId();
            }
        }

        $collection->addIdFilter($wanted);

        if ($onlyActive && $disabledIds = $this->getDisabledIds()) {
            $collection->addFieldToFilter('category_id', ['nin' => $disabledIds]);
        }

        if (!$toLoad) {
            return $this;
        }

        $collection->load();

        foreach ($collection as $category) {
            $node = $this->getNodeById($category->getId());

            if ($node) {
                $node->addData($category->getData());
            }
        }

        // A node the collection did not return is not visible here - the store
        // filter or the exclusion list removed it - so it leaves the tree. The
        // root has no parent and must stay whatever happens.
        foreach ($this->getNodes() as $node) {
            if (!$collection->getItemById($node->getId()) && $node->getParent()) {
                $this->removeNode($node);
            }
        }

        return $this;
    }

    /**
     * Inactive categories. The blog marks none itself; another module can,
     * from the INACTIVE_IDS_EVENT, by calling this on the tree it is handed.
     *
     * @param mixed $ids
     *
     * @return $this
     */
    public function addInactiveCategoryIds($ids)
    {
        $this->inactiveCategoryIds = array_merge($ids, $this->getInactiveCategoryIds());

        return $this;
    }

    /**
     * Starts the list over, empty, and gives other modules the chance to fill it.
     *
     * @return $this
     */
    public function initInactiveCategoryIds()
    {
        $this->inactiveCategoryIds = [];
        $this->eventManager->dispatch(self::INACTIVE_IDS_EVENT, ['tree' => $this]);

        return $this;
    }

    /**
     * @return array
     */
    public function getInactiveCategoryIds()
    {
        return is_array($this->inactiveCategoryIds)
            ? $this->inactiveCategoryIds
            : $this->initInactiveCategoryIds()->inactiveCategoryIds;
    }

    /**
     * @return array
     */
    public function getDisabledIds()
    {
        /* implement this for frontend */
        return [];
    }

    /**
     * Retrieve inactive Blog Category item ids
     *
     * @return array
     */
    public function getInactiveItemIds()
    {
        /* implement this for frontend */
        return [];
    }

    /**
     * Check is Blog Category items active
     *
     * @return bool
     */
    public function getItemIsActive()
    {
        //implement this for frontend
        return false;
    }

    /**
     * Get Categories collection
     *
     * @param boolean $sorted
     *
     * @return Collection
     */
    public function getCollection($sorted = false)
    {
        return $this->collection ??= $this->getDefaultCollection($sorted);
    }

    /**
     * Set collection
     *
     * @param Collection $collection
     *
     * @return $this
     */
    public function setCollection($collection)
    {
        $this->collection = $collection;

        return $this;
    }

    /**
     * Get default collection
     *
     * @param boolean $sorted
     *
     * @return Collection
     */
    public function getDefaultCollection($sorted = false)
    {
        $collection = $this->collectionFactory->create();

        if ($sorted) {
            // A string names the field to sort on; anything else truthy means
            // the default.
            $collection->addFieldToSort(is_string($sorted) ? $sorted : 'name');
        }

        return $collection;
    }

    /**
     * Moves a category, through the model.
     *
     * This called `$this->categoryResource->move()`, a method the category
     * resource does not have, so it could only end in a fatal error - and the
     * `Dbp::move()` after it rewrites paths with its own SQL, which knows
     * nothing of `parent_id` or `children_count`. `Category::move()` refuses
     * the moves that would break the tree, keeps those right, and cleans the
     * cache; the admin's drag and drop already goes through it. A caller
     * holding this tree reloads it afterwards.
     *
     * @param Node $category
     * @param Node $newParent
     * @param Node|null $prevNode
     * @throws Exception
     */
    public function move($category, $newParent, $prevNode = null)
    {
        $this->categoryFactory->create()->load((int)$category->getId())
            ->move((int)$newParent->getId(), $prevNode ? (int)$prevNode->getId() : null);
    }


    /**
     * Load whole Blog Category tree, that will include specified Categories ids.
     *
     * @param array $ids
     * @param bool $addCollectionData
     *
     * @return $this|bool
     */
    public function loadByIds($ids, $addCollectionData = true)
    {
        $levelField = $this->_conn->quoteIdentifier('level');
        $pathField  = $this->_conn->quoteIdentifier('path');
        // load first two levels, if no ids specified
        if (empty($ids)) {
            $select = $this->_conn
                ->select()
                ->from($this->_table, 'category_id')
                ->where($levelField . ' <= 2');
            $ids    = $this->_conn->fetchCol($select);
        }
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        foreach ($ids as $key => $id) {
            $ids[$key] = (int) $id;
        }

        // collect paths of specified IDs and prepare to collect all their parents and neighbours
        $select = $this->_conn
            ->select()
            ->from($this->_table, ['path', 'level'])
            ->where('category_id IN (?)', $ids);

        $conditions = [];
        $bindValues  = [];
        $bindIndex   = 0;

        foreach ($this->_conn->fetchAll($select) as $item) {
            $pathIds = explode('/', $item['path']);
            $level   = (int) $item['level'];
            while ($level > 0) {
                $lastId              = end($pathIds);
                $lastIndex           = key($lastId);
                $pathIds[$lastIndex] = '%';
                $path                = implode('/', $pathIds);
                $levelPlaceholder    = ':level_' . $bindIndex;
                $pathPlaceholder     = ':path_' . $bindIndex;
                $conditions[]        = "{$levelField}={$levelPlaceholder} AND {$pathField} LIKE {$pathPlaceholder}";
                $bindValues[$levelPlaceholder] = $level;
                $bindValues[$pathPlaceholder]  = $path;
                $bindIndex++;
                array_pop($pathIds);
                $level--;
            }
        }

        // get all required records
        if ($addCollectionData) {
            $select = $this->createCollectionDataSelect();
        } else {
            $select = clone $this->_select;
            $select->order($this->_orderField . ' ' . Select::SQL_ASC);
        }

        if (!empty($conditions)) {
            $select->where(implode(' OR ', $conditions), $bindValues);
        }

        // get array of records and add them as nodes to the tree
        $arrNodes = $this->_conn->fetchAll($select);
        if (!$arrNodes) {
            return false;
        }
        $childrenItems = [];
        foreach ($arrNodes as $key => $nodeInfo) {
            $pathToParent = explode('/', $nodeInfo[$this->_pathField]);
            array_pop($pathToParent);
            $pathToParent                   = implode('/', $pathToParent);
            $childrenItems[$pathToParent][] = $nodeInfo;
        }
        $this->addChildNodes($childrenItems, '', null);

        return $this;
    }

    /**
     * @param bool $sorted
     * @return Select
     */
    public function createCollectionDataSelect($sorted = true)
    {
        return $this->getDefaultCollection($sorted ? $this->_orderField : false)->getSelect();
    }

    /**
     * Get real existing Blog Category ids by specified ids
     *
     * @param array $ids
     *
     * @return array
     */
    public function getExistingCategoryIdsBySpecifiedIds($ids)
    {
        if (!$ids) {
            return [];
        }

        $connection = $this->_conn;

        return $connection->fetchCol(
            $connection->select()
                ->from($this->_table, ['category_id'])
                ->where('category_id IN (?)', is_array($ids) ? $ids : [$ids])
        );
    }
}
