<?php
/**
 * SMCstylus_Blog – Model: Resource model for Traffic.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Class Traffic
 * @package SMCstylus\Blog\Model\ResourceModel
 */
class Traffic extends AbstractDb
{
    /**
     * Define main table
     */
    public function _construct()
    {
        $this->_init('smcstylus_blog_post_traffic', 'traffic_id');
    }

    /**
     * Adds one view to a post's counter.
     *
     * Reading the number, adding one in PHP and writing it back loses views:
     * two readers of the same post both write the same number, and the second
     * write silently discards the first. One statement cannot be interleaved
     * that way, and it is one query rather than two.
     *
     * @param int $postId
     *
     * @return void
     */
    public function incrementView($postId)
    {
        $connection = $this->getConnection();

        // COALESCE because the column is nullable and NULL + 1 is NULL, which
        // would leave an older row stuck at no count at all.
        $updated = $connection->update(
            $this->getMainTable(),
            ['view_count' => new Expression('COALESCE(view_count, 0) + 1')],
            ['post_id = ?' => (int)$postId]
        );

        if (!$updated) {
            // ponytail: two first views of the same post can both arrive here
            // and insert a row. The table's unique key covers post_id together
            // with traffic_id, so it enforces nothing on post_id alone and
            // there is nothing to lean on; closing it needs a schema change.
            $connection->insert($this->getMainTable(), ['post_id' => (int)$postId, 'view_count' => 1]);
        }
    }

    /**
     * Starts a post's counter at zero, unless it already has one.
     *
     * @param int $postId
     *
     * @return void
     */
    public function startViewCounter($postId)
    {
        $connection = $this->getConnection();

        $existing = $connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), 'traffic_id')
                ->where('post_id = ?', (int)$postId)
        );

        if (!$existing) {
            $connection->insert($this->getMainTable(), ['post_id' => (int)$postId, 'view_count' => 0]);
        }
    }
}
