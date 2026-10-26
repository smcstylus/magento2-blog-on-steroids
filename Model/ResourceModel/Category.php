<?php
/**
 * SMCstylus_Blog – Model: Resource model for Category.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Framework\DataObject;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use SMCstylus\Blog\Model\ResourceModel\AbstractBlogResource;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Category as CategoryModel;

/**
 * Class Category
 * @package SMCstylus\Blog\Model\ResourceModel
 */
class Category extends AbstractBlogResource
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
     * Post relation model
     *
     * @var string
     */
    public $categoryPostTable;

    /**
     * @var Data
     */
    public $helperData;

    /**
     * Category constructor.
     *
     * @param Data $helperData
     * @param DateTime $date
     * @param ManagerInterface $eventManager
     * @param Context $context
     */
    public function __construct(
        Context $context,
        DateTime $date,
        ManagerInterface $eventManager,
        Data $helperData
    ) {
        $this->helperData   = $helperData;
        $this->date         = $date;
        $this->eventManager = $eventManager;

        parent::__construct($context);
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('smcstylus_blog_category', 'category_id');

        // The link tables, read by the importers and widgets as well.
        $this->categoryPostTable = $this->getTable('smcstylus_blog_post_category');
    }

    /**
     * Before save call back
     *
     * @param AbstractModel $object
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $name = trim((string)$object->getName());
        if ($name === '') {
            throw new LocalizedException(__('Category name cannot be empty.'));
        }
        $object->setName($name);
        if ($object->hasData('url_key')) {
            $object->setUrlKey(trim((string)$object->getUrlKey()));
        }

        $object->setUpdatedAt($this->date->date());
        if ($object->isObjectNew()) {
            $object->setCreatedAt($this->date->date());
        }
        /** @var CategoryModel $object */
        parent::_beforeSave($object);

        if (!$object->getChildrenCount()) {
            $object->setChildrenCount(0);
        }

        if ($object->isObjectNew()) {
            if ($object->getPosition() === null) {
                $object->setPosition($this->getMaxPosition($object->getPath()) + 1);
            }
            $path          = explode('/', trim($object->getPath(), '/'));
            $path          = array_filter($path);
            $level         = count($path) - ($object->getId() ? 1 : 0);
            $toUpdateChild = array_diff($path, [$object->getId()]);

            if (!$object->hasPosition()) {
                $object->setPosition($this->getMaxPosition(implode('/', $toUpdateChild)) + 1);
            }
            if (!$object->hasLevel()) {
                $object->setLevel($level);
            }
            if (!$object->hasParentId() && $level) {
                $object->setParentId($path[$level - 1]);
            }
            if (!$object->getId()) {
                $object->setPath(implode('/', $path) . '/');
            }

            // An Expression, not a string: as a string this set every ancestor's
            // counter to the numeric value of "children_count+1", which is zero.
            $this->getConnection()->update(
                $this->getMainTable(),
                ['children_count' => new Expression('children_count + 1')],
                ['category_id IN(?)' => $toUpdateChild]
            );
        }

        if (is_array($object->getStoreIds())) {
            $object->setStoreIds(implode(',', $object->getStoreIds()));
        }

        $object->setUrlKey(
            $this->helperData->generateUrlKey($this, $object, $object->getUrlKey() ?: $object->getName())
        );

        return $this;
    }

    /**
     * @param AbstractModel $object
     *
     * @return AbstractDb
     * @throws LocalizedException
     */
    protected function _afterSave(AbstractModel $object)
    {
        // A new category is saved carrying its parent's path and a trailing
        // slash, because its own id does not exist until now.
        if (str_ends_with((string)$object->getPath(), '/')) {
            $object->setPath($object->getPath() . $object->getId());
            $this->savePath($object);
        }

        $this->savePostRelation($object);

        return parent::_afterSave($object);
    }

    /**
     * @param string $path
     *
     * @return int|string
     */
    protected function getMaxPosition($path)
    {
        $adapter       = $this->getConnection();
        $positionField = $adapter->quoteIdentifier('position');

        // Cast, because a caller that forgot the path used to reach
        // explode('/', null) and take the whole save down with a TypeError.
        $path          = (string)$path;
        $level         = count(explode('/', $path));
        $bind          = ['c_level' => $level, 'c_path' => $path . '/%'];
        $select        = $adapter->select()->from(
            $this->getTable('smcstylus_blog_category'),
            'MAX(' . $positionField . ')'
        )->where(
            $adapter->quoteIdentifier('path') . ' LIKE :c_path'
        )->where(
            $adapter->quoteIdentifier('level') . ' = :c_level'
        );

        $position = $adapter->fetchOne($select, $bind);
        if (!$position) {
            $position = 0;
        }

        return $position;
    }

    /**
     * Update path field
     *
     * @param Object $object
     *
     * @return $this
     * @throws LocalizedException
     */
    public function savePath($object)
    {
        if (!$object->getId()) {
            return $this;
        }

        $this->getConnection()->update(
            $this->getMainTable(),
            ['path' => $object->getPath()],
            ['category_id = ?' => $object->getId()]
        );

        // The cached segments no longer describe the stored path.
        $object->unsetData('path_ids');

        return $this;
    }

    /**
     * @param AbstractModel $object
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function _beforeDelete(AbstractModel $object)
    {
        parent::_beforeDelete($object);

        $parentIds = $object->getParentIds();

        if ($parentIds) {
            // The category counts alongside everything below it.
            $removed = (int)$object->getChildrenCount() + 1;

            // An Expression, not a string: passed as a string, MySQL read
            // "children_count - 3" as a number, which is zero, so deleting a
            // category set every ancestor's counter to nothing instead of
            // taking three off it. The root category on this installation says
            // it has no children at all.
            $this->getConnection()->update(
                $this->getMainTable(),
                ['children_count' => new Expression('children_count - ' . $removed)],
                ['category_id IN(?)' => $parentIds]
            );
        }

        $this->deleteChildren($object);

        return $this;
    }

    /**
     * @param DataObject $object
     *
     * @return $this
     * @throws LocalizedException
     */
    public function deleteChildren(DataObject $object)
    {
        $connection = $this->getConnection();

        $childrenIds = $connection->fetchCol(
            $connection->select()
                ->from($this->getMainTable(), 'category_id')
                ->where($connection->quoteIdentifier('path') . ' LIKE ?', $object->getPath() . '/%')
        );

        if ($childrenIds) {
            $connection->delete($this->getMainTable(), ['category_id IN (?)' => $childrenIds]);
        }

        $object->setDeletedChildrenIds($childrenIds);

        return $this;
    }

    /**
     * @param CategoryModel $category
     * @param CategoryModel $newParent
     * @param null $afterCategoryId
     *
     * @return $this
     * @throws LocalizedException
     */
    public function changeParent(
        CategoryModel $category,
        CategoryModel $newParent,
        $afterCategoryId = null
    ) {
        $connection = $this->getConnection();
        $table      = $this->getMainTable();
        $pathField  = $connection->quoteIdentifier('path');
        $levelField = $connection->quoteIdentifier('level');

        // The branch is the category plus everything below it, and that is what
        // leaves one set of ancestors and arrives at the other.
        $branchSize = (int)$this->getChildrenCount($category->getId()) + 1;

        $connection->update(
            $table,
            ['children_count' => new Expression('children_count - ' . $branchSize)],
            ['category_id IN(?)' => $category->getParentIds()]
        );
        $connection->update(
            $table,
            ['children_count' => new Expression('children_count + ' . $branchSize)],
            ['category_id IN(?)' => $newParent->getPathIds()]
        );

        $position = $this->processPositions($category, $newParent, $afterCategoryId);
        $newPath  = $newParent->getPath() . '/' . $category->getId();
        $newLevel = (int)$newParent->getLevel() + 1;

        // Everything below the branch keeps its shape: the old prefix is
        // swapped for the new one and every level shifts by the same amount.
        $connection->update(
            $table,
            [
                'path'  => new Expression(sprintf(
                    'REPLACE(%s, %s, %s)',
                    $pathField,
                    $connection->quote($category->getPath() . '/'),
                    $connection->quote($newPath . '/')
                )),
                'level' => new Expression($levelField . ' + ' . ($newLevel - (int)$category->getLevel()))
            ],
            [$pathField . ' LIKE ?' => $category->getPath() . '/%']
        );

        $moved = [
            'path'      => $newPath,
            'level'     => $newLevel,
            'position'  => $position,
            'parent_id' => $newParent->getId(),
        ];

        $connection->update($table, $moved, ['category_id = ?' => $category->getId()]);

        $category->addData($moved);
        $category->unsetData('path_ids');

        return $this;
    }

    /**
     * @param CategoryModel $category
     * @param CategoryModel $newParent
     * @param int|null $afterCategoryId
     *
     * @return int|string
     * @throws LocalizedException
     */
    public function processPositions(
        CategoryModel $category,
        CategoryModel $newParent,
        $afterCategoryId
    ) {
        $table   = $this->getMainTable();
        $connect = $this->getConnection();
        /** Get old category position */
        $positionOld = $category->getPosition();
        /** Get new category position */
        if (empty($afterCategoryId)) {
            $positionNew = 1;
        } else {
            $select      = $connect->select()->from($table, 'position')->where('category_id = :category_id');
            $positionNew = $connect->fetchOne($select, ['category_id' => $afterCategoryId]);
        }

        /** Update position when the item is moved */
        /** Move to other category parent */
        if ($category->getParentId() != $newParent->getId()) {
            if ($afterCategoryId == 0) {
                $positionNew = 0;
            }
            $positionNew++;
            $connect->update(
                $table,
                ['position' => new Expression('`position` - 1')],
                ['parent_id = ?' => (int)$category->getParentId(), 'position >= ?' => (int)$positionOld]
            );
            $connect->update(
                $table,
                ['position' => new Expression('`position` + 1')],
                ['parent_id = ?' => (int)$newParent->getId(), 'position >= ?' => (int)$positionNew]
            );
        } else {
            /** Move in the same parent */
            /** Move down */
            if ($positionNew > $positionOld) {
                $connect->update(
                    $table,
                    ['position' => new Expression('`position` - 1')],
                    ['parent_id = ?' => (int)$newParent->getId(), 'position <= ?' => (int)$positionNew]
                );
                $connect->update(
                    $table,
                    ['position' => new Expression('`position` + 1')],
                    ['parent_id = ?' => (int)$newParent->getId(), 'position < ?' => (int)$positionOld]
                );
            } else {
                /** Move up */
                $positionNew++;
                if (empty($afterCategoryId)) {
                    $positionNew = 1;
                }
                $connect->update(
                    $table,
                    ['position' => new Expression('`position` + 1')],
                    ['parent_id = ?' => (int)$newParent->getId(), 'position >= ?' => (int)$positionNew]
                );
                $connect->update(
                    $table,
                    ['position' => new Expression('`position` - 1')],
                    ['parent_id = ?' => (int)$newParent->getId(), 'position > ?' => (int)$positionOld]
                );
            }
        }

        return $positionNew;
    }

    /**
     * @param int $categoryId
     *
     * @return string
     * @throws LocalizedException
     */
    public function getChildrenCount($categoryId)
    {
        $connection = $this->getConnection();

        return $connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), 'children_count')
                ->where('category_id = ?', (int)$categoryId)
        );
    }

    /**
     * @param CategoryModel $category
     *
     * @return array
     */
    public function getPostsPosition(CategoryModel $record)
    {
        return $this->postsPositionFor($this->categoryPostTable, $record->getId());
    }

    /**
     * @param CategoryModel $category
     *
     * @return $this
     */
    public function savePostRelation(CategoryModel $category)
    {
        $this->savePostLinks($category, $this->categoryPostTable);

        return $this;
    }

    /**
     * @param string $importType
     *
     * @throws LocalizedException
     */
    public function deleteImportItems($importType)
    {
        $adapter = $this->getConnection();
        $adapter->delete($this->getMainTable(), $adapter->quoteInto('`import_source` LIKE ?', $importType . '%'));
    }
}
