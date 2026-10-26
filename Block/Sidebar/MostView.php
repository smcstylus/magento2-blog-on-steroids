<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for MostView.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Sidebar;

use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;

/**
 * Class MostView
 * @package SMCstylus\Blog\Block\Sidebar
 */
class MostView extends Frontend
{
    /**
     * @return Collection
     */
    public function getMostViewPosts()
    {
        $collection = $this->helperData->getPostList();
        $collection->getSelect()
            ->joinLeft(
                ['traffic' => $collection->getTable('smcstylus_blog_post_traffic')],
                'main_table.post_id=traffic.post_id',
                'view_count'
            )
            // A post with no traffic row joins to NULL, and most have none, so
            // ordering on the raw column leaves nearly every post tied and the
            // widget's contents up to whichever plan MySQL picks that day. The
            // newest post wins a tie, which is at least a reason.
            ->order(new \Zend_Db_Expr('COALESCE(view_count, 0) DESC'))
            ->order('main_table.publish_date DESC')
            ->order('main_table.post_id DESC')
            ->limit((int)$this->helperData->getBlogConfig('sidebar/recent_post/number_mostview_posts') ?: 4);

        return $collection;
    }

    /**
     * @return Collection
     */
    public function getRecentPost()
    {
        $collection = $this->helperData->getPostList();
        $collection->getSelect()
            // Posts published on the same day would otherwise come back in
            // whatever order the table hands them over.
            ->order('main_table.publish_date DESC')
            ->order('main_table.post_id DESC')
            ->limit((int)$this->helperData->
            getBlogConfig('sidebar/recent_post/number_recent_posts') ?: 4);

        return $collection;
    }
}
