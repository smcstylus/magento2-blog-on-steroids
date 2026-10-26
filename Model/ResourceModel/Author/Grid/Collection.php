<?php
/**
 * SMCstylus_Blog – Collection: the rows of the author grid.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel\Author\Grid;

use Magento\Framework\DB\Select;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * Each author with how many posts name them. The grid's columns are aliases
 * in the select, so they sort as they are; filters go through the map.
 *
 * Before: sorting by "Created" sorted by the update date; "customer_name"
 * pointed at a `user_name` column the author table does not have; and a
 * "Qty of Post" filter matched by LIKE - 1 found 10 and 21 - while the
 * total counted none, since the count dropped the grouping the filter needs.
 */
class Collection extends SearchResult
{
    protected function _initSelect()
    {
        parent::_initSelect();

        $this->getSelect()
            ->joinLeft(
                ['post' => $this->getTable('smcstylus_blog_post')],
                'main_table.user_id = post.author_id',
                ['qty_post' => 'COUNT(post.post_id)']
            )
            ->columns([
                'smcstylus_created_at' => 'main_table.created_at',
                'smcstylus_updated_at' => 'main_table.updated_at',
            ])
            ->group('main_table.user_id');

        foreach (['name', 'url_key', 'created_at', 'updated_at'] as $column) {
            $this->addFilterToMap($column, 'main_table.' . $column);
        }
        $this->addFilterToMap('smcstylus_created_at', 'main_table.created_at');
        $this->addFilterToMap('smcstylus_updated_at', 'main_table.updated_at');

        return $this;
    }

    public function addFieldToFilter($field, $condition = null)
    {
        if ($field !== 'qty_post') {
            return parent::addFieldToFilter($field, $condition);
        }

        $wanted = is_array($condition) ? (string)reset($condition) : (string)$condition;
        $this->getSelect()->having('COUNT(post.post_id) = ?', (int)trim($wanted, '% '));

        return $this;
    }

    /**
     * Counts the grouped rows themselves, so a filter on the post count
     * counts what it shows.
     */
    public function getSelectCountSql()
    {
        $rows = clone $this->getSelect();
        $rows->reset(Select::ORDER)->reset(Select::LIMIT_COUNT)->reset(Select::LIMIT_OFFSET);

        return $this->getConnection()->select()->from(['grid' => $rows], ['COUNT(*)']);
    }
}
