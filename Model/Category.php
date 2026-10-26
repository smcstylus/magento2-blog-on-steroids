<?php
/**
 * SMCstylus_Blog – Model: Data model for Category.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model;

use Exception;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;

/**
 * @method Category setName($name)
 * @method Category setDescription($description)
 * @method Category setUrlKey($urlKey)
 * @method Category setEnabled($enabled)
 * @method Category setMetaTitle($metaTitle)
 * @method Category setMetaDescription($metaDescription)
 * @method Category setMetaKeywords($metaKeywords)
 * @method Category setMetaRobots($metaRobots)
 * @method mixed getName()
 * @method mixed getDescription()
 * @method mixed getUrlKey()
 * @method mixed getEnabled()
 * @method mixed getMetaTitle()
 * @method mixed getMetaDescription()
 * @method mixed getMetaKeywords()
 * @method mixed getMetaRobots()
 * @method Category setParentId(int $parentId)
 * @method int getParentId()
 * @method Category setPath(string $path)
 * @method string getPath()
 * @method Category setPosition(int $path)
 * @method int getPosition()
 * @method Category setChildrenCount(int $path)
 * @method int getChildrenCount()
 * @method Category setCreatedAt(string $createdAt)
 * @method string getCreatedAt()
 * @method Category setUpdatedAt(string $updatedAt)
 * @method string getUpdatedAt()
 * @method Category setMovedCategoryId(string $id)
 * @method Category setAffectedCategoryIds(array $ids)
 * @method Category setPostsData(array $data)
 * @method array getPostsData()
 * @method Category setIsChangedPostList(bool $flag)
 * @method bool getIsChangedPostList()
 * @method Category setAffectedPostIds(array $ids)
 * @method bool getAffectedPostIds()
 */
class Category extends AbstractModel
{
    use \SMCstylus\Blog\Model\Concern\CacheIdentity;
    use \SMCstylus\Blog\Model\Concern\PostsPosition;

    /**
     * Cache tag
     *
     * @var string
     */
    const CACHE_TAG = 'smcstylus_blog_category';

    /**
     * The row every other category hangs under. It is structure, not a
     * category anyone writes posts in, so it is never offered as a choice.
     */
    public const ROOT_CATEGORY_ID = 1;

    /**
     * Cache tag
     *
     * @var string
     */
    protected $_cacheTag = 'smcstylus_blog_category';

    /**
     * Event prefix
     *
     * @var string
     */
    protected $_eventPrefix = 'smcstylus_blog_category';

    /**
     * Blog Category Factory
     *
     * @var CategoryFactory
     */
    public $categoryFactory;

    /**
     * Category constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param CategoryFactory $categoryFactory
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        CategoryFactory $categoryFactory,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->categoryFactory = $categoryFactory;

        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(ResourceModel\Category::class);
    }

    /**
     * get entity default values
     *
     * @return array
     */
    public function getDefaultValues()
    {
        $values = [];
        $values['store_ids'] = '1';
        $values['enabled'] = '1';

        return $values;
    }

    /**
     * get tree path ids
     *
     * @return array
     */
    public function getPathIds()
    {
        // Read from the path every time rather than cached under `path_ids`:
        // a move rewrites the path, and the cached copy went on answering with
        // where the category used to be.
        return array_values(array_filter(explode('/', (string)$this->getPath()), 'strlen'));
    }

    /**
     * get all parent ids
     *
     * @return array
     */
    public function getParentIds()
    {
        return array_diff($this->getPathIds(), [$this->getId()]);
    }

    /**
     * Moves this category, and everything below it, under another.
     *
     * Three moves make no sense and are refused before anything is touched:
     * moving a category that was never saved, moving it under a parent that
     * does not exist, and moving it under itself or anything below it.
     *
     * The last two were not refused. `load()` returns an empty model rather
     * than throwing, so the catch meant for a missing parent could never fire
     * and the move went ahead against nothing. And only "under itself" was
     * checked, so a category could be put under its own grandchild - its path
     * then runs through itself, the tree stops being a tree, and the branch
     * disappears from every listing that walks it.
     *
     * @param int $parentId
     * @param int|null $afterCategoryId
     * @return $this
     * @throws LocalizedException
     * @throws Exception
     */
    public function move($parentId, $afterCategoryId)
    {
        if (!$this->getId()) {
            throw new LocalizedException(__('Only a saved Blog Category can be moved.'));
        }

        $parent = $this->categoryFactory->create()->load($parentId);

        if (!$parent->getId()) {
            throw new LocalizedException(
                __('The Blog Category cannot be moved: the new parent Blog Category no longer exists.')
            );
        }

        // The parent's path lists the parent and every category above it, so
        // finding this one in it means the parent is this or lies below it.
        if (in_array((string)$this->getId(), array_map('strval', $parent->getPathIds()), true)) {
            throw new LocalizedException(
                __('A Blog Category cannot be moved under itself or under one of its own subcategories.')
            );
        }

        $previousParentId = $this->getParentId();
        $this->setMovedCategoryId($this->getId());

        $eventParams = [
            $this->_eventObject => $this,
            'parent' => $parent,
            'category_id' => $this->getId(),
            'prev_parent_id' => $previousParentId,
            'parent_id' => $parentId,
        ];

        $resource = $this->_getResource();
        $resource->beginTransaction();

        try {
            $this->_eventManager->dispatch($this->_eventPrefix . '_move_before', $eventParams);
            $resource->changeParent($this, $parent, $afterCategoryId);
            $this->_eventManager->dispatch($this->_eventPrefix . '_move_after', $eventParams);
            $resource->commit();
        } catch (Exception $e) {
            $resource->rollBack();
            throw $e;
        }

        $this->setAffectedCategoryIds([$this->getId(), $previousParentId, $parentId]);
        $this->_eventManager->dispatch($this->_eventPrefix . '_move', $eventParams);
        $this->_cacheManager->clean([self::CACHE_TAG]);

        return $this;
    }


}
