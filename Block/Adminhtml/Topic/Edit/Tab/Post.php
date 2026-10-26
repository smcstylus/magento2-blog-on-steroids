<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Post.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Topic\Edit\Tab;

use SMCstylus\Blog\Block\Adminhtml\AbstractPostSelectionTab;
use SMCstylus\Blog\Model\Topic;

/**
 * Class Post
 * @package SMCstylus\Blog\Block\Adminhtml\Topic\Edit\Tab
 */
class Post extends AbstractPostSelectionTab
{
    /**
     * The topic being edited.
     *
     * @return Topic
     */
    public function getTopic()
    {
        return $this->coreRegistry->registry('smcstylus_blog_topic');
    }

    /**
     * @return Topic
     */
    protected function selectionOwner()
    {
        return $this->getTopic();
    }

    /**
     * @return string
     */
    protected function linkTable(): string
    {
        return 'smcstylus_blog_post_topic';
    }

    /**
     * @return string
     */
    protected function linkColumn(): string
    {
        return 'topic_id';
    }

    /**
     * @return string
     */
    protected function submittedSelectionKey(): string
    {
        return 'topic_posts';
    }

    /**
     * @return string
     */
    protected function tabRoute(): string
    {
        return 'smcstylus_blog/topic/posts';
    }
}
