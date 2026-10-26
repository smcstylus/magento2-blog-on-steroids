<?php
/**
 * SMCstylus_Blog – Model: shared base for the blog resource models.
 *
 * The blog entities answer the same handful of questions about themselves, and
 * each resource model held its own copy of the query: what is this record
 * called, is some other record already using this URL key, did an import bring
 * this one in, and which posts are attached to it in what order.
 *
 * Every one of those differs only by the entity's own id column, which
 * `getIdFieldName()` already knows, so they are written once here. The save,
 * delete and tree-keeping methods stay with the entities that need them.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Class AbstractBlogResource
 * @package SMCstylus\Blog\Model\ResourceModel
 */
abstract class AbstractBlogResource extends AbstractDb
{
    /**
     * The id of the record this import source and foreign id already produced,
     * or a falsy value when the import has not been run for it.
     *
     * @param string $importSource
     * @param string|int $oldId
     *
     * @return string|false
     */
    public function isImported($importSource, $oldId)
    {
        return $this->fetchIdWhere('import_source = :import_source', [
            'import_source' => $importSource . '-' . $oldId
        ]);
    }

    /**
     * The id of the record already holding this URL key, or a falsy value when
     * the key is free.
     *
     * @param string $urlKey
     *
     * @return string|false
     */
    public function isDuplicateUrlKey($urlKey)
    {
        return $this->fetchIdWhere('url_key = :url_key', ['url_key' => $urlKey]);
    }

    /**
     * One record's name.
     *
     * @param int|string $recordId
     *
     * @return string|false
     */
    protected function nameById($recordId)
    {
        $connection = $this->getConnection();
        $idField = $this->getIdFieldName();

        $select = $connection->select()
            ->from($this->getMainTable(), 'name')
            ->where($idField . ' = :' . $idField);

        return $connection->fetchOne($select, [$idField => (int)$recordId]);
    }

    /**
     * Brings a record's links to posts in line with the list its form sent,
     * `[postId => position]` (categories) or `[postId => ['position' => n]]`
     * (tags, topics). A list not sent at all - Posts tab never opened, inline
     * edit, mass action, import - leaves the links alone; an empty one clears
     * them.
     *
     * Tags, topics and categories each carried their own copy of this.
     *
     * @param AbstractModel $record
     * @param string $linkTable keyed by this entity's id column and post_id
     */
    protected function savePostLinks(AbstractModel $record, string $linkTable): void
    {
        $record->setData('is_changed_post_list', false);
        $posts = $record->getData('posts_data');
        if (!is_array($posts)) {
            return;
        }

        $wanted = [];
        foreach ($posts as $postId => $position) {
            $wanted[(int)$postId] = (int)(is_array($position) ? ($position['position'] ?? 0) : $position);
        }
        unset($wanted[0]);
        $current = array_map('intval', $this->postsPositionFor($linkTable, $record->getId()));

        $added = array_diff_key($wanted, $current);
        $removed = array_keys(array_diff_key($current, $wanted));
        $moved = array_diff_assoc(array_intersect_key($wanted, $current), $current);

        $column = $this->getIdFieldName();
        $recordId = (int)$record->getId();
        $connection = $this->getConnection();
        if ($removed) {
            $connection->delete($linkTable, [$column . ' = ?' => $recordId, 'post_id IN (?)' => $removed]);
        }
        if ($added) {
            $rows = [];
            foreach ($added as $postId => $position) {
                $rows[] = [$column => $recordId, 'post_id' => $postId, 'position' => $position];
            }
            $connection->insertMultiple($linkTable, $rows);
        }
        foreach ($moved as $postId => $position) {
            $connection->update(
                $linkTable,
                ['position' => $position],
                [$column . ' = ?' => $recordId, 'post_id = ?' => $postId]
            );
        }

        $kind = substr($column, 0, -strlen('_id'));
        if ($added || $removed) {
            $this->eventManager->dispatch(
                "smcstylus_blog_{$kind}_change_posts",
                [$kind => $record, 'post_ids' => array_merge(array_keys($added), $removed)]
            );
        }
        $affected = array_merge(array_keys($added), $removed, array_keys($moved));
        if ($affected) {
            $record->setData('is_changed_post_list', true);
            $record->setData('affected_post_ids', $affected);
        }
    }

    /**
     * The posts attached to a record, as post id => position.
     *
     * @param string $linkTable the table joining this entity to posts
     * @param int|string $recordId
     *
     * @return array
     */
    protected function postsPositionFor($linkTable, $recordId)
    {
        $connection = $this->getConnection();
        $idField = $this->getIdFieldName();

        $select = $connection->select()
            ->from($linkTable, ['post_id', 'position'])
            ->where($idField . ' = :' . $idField);

        return $connection->fetchPairs($select, [$idField => (int)$recordId]);
    }

    /**
     * The id of the first record matching a condition on the main table.
     *
     * @param string $where a condition with named placeholders
     * @param array $binds
     *
     * @return string|false
     */
    private function fetchIdWhere($where, array $binds)
    {
        $connection = $this->getConnection();

        $select = $connection->select()
            ->from($this->getMainTable(), $this->getIdFieldName())
            ->where($where);

        return $connection->fetchOne($select, $binds);
    }

    /**
     * Joins a field an admin form submits as a list into the single value its
     * column holds.
     *
     * Four resources carried their own copy of this test and this join.
     *
     * @param AbstractModel $object
     * @param string $field
     * @param string|null $target the column, when it is named differently
     *
     * @return void
     */
    protected function joinArrayField(AbstractModel $object, $field, $target = null)
    {
        $value = $object->getData($field);

        if (is_array($value)) {
            $object->setData($target ?: $field, implode(',', $value));
        }
    }

    /**
     * Stores a field submitted as a per-store map as the json its column holds.
     *
     * @param AbstractModel $object
     * @param string $field
     *
     * @return void
     */
    protected function encodeArrayField(AbstractModel $object, $field)
    {
        $value = $object->getData($field);

        if (is_array($value)) {
            $object->setData($field, json_encode($value));
        }
    }
}
