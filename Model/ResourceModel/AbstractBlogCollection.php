<?php
/**
 * SMCstylus_Blog – Model: shared base for the blog entity collections.
 *
 * Posts, categories, tags and topics are all listed the same way, and each
 * collection carried its own copy of three things: a count query that ignores
 * grouping, an option list keyed by the entity's own id, and an id filter
 * accepting an array, a single number or a comma-separated list.
 *
 * All three are expressed here in terms of `getIdFieldName()`, so a collection
 * only has to name its model and resource as it always did.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Framework\DB\Select;
use Magento\Sales\Model\ResourceModel\Collection\AbstractCollection;

/**
 * Class AbstractBlogCollection
 * @package SMCstylus\Blog\Model\ResourceModel
 */
abstract class AbstractBlogCollection extends AbstractCollection
{
    /**
     * The count query, with any grouping dropped.
     *
     * A grouped select counts one row per group rather than the total, which
     * is never what a pager wants.
     *
     * @return Select
     */
    public function getSelectCountSql()
    {
        return parent::getSelectCountSql()->reset(Select::GROUP);
    }

    /**
     * Options identify a record by this collection's own primary key, whatever
     * value field the caller suggests.
     *
     * @param string|null $valueField
     * @param string $labelField
     * @param array $additional
     *
     * @return array
     */
    protected function _toOptionArray($valueField = null, $labelField = 'name', $additional = [])
    {
        return parent::_toOptionArray($this->getIdFieldName(), $labelField, $additional);
    }

    /**
     * Narrows the collection to the given ids.
     *
     * Callers hand these over in whichever shape they happen to hold: a list,
     * a single id, or a comma-separated string from a form.
     *
     * @param array|int|string $ids
     *
     * @return $this
     */
    public function addIdFilter($ids)
    {
        $condition = $this->idFilterCondition($ids);

        if ($condition) {
            $this->addFieldToFilter($this->getIdFieldName(), $condition);
        }

        return $this;
    }

    /**
     * The filter condition for $ids, or an empty value when they say nothing
     * worth filtering on.
     *
     * @param mixed $ids
     *
     * @return array|string|int
     */
    private function idFilterCondition($ids)
    {
        if (is_array($ids)) {
            return $ids ? ['in' => $ids] : '';
        }

        if (is_numeric($ids)) {
            return $ids;
        }

        if (is_string($ids)) {
            return ['in' => explode(',', $ids)];
        }

        return '';
    }
}
