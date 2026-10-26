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

namespace SMCstylus\Blog\Block\Adminhtml\Tag\Edit\Tab;

use SMCstylus\Blog\Block\Adminhtml\AbstractPostSelectionTab;
use SMCstylus\Blog\Model\Tag;

/**
 * Class Post
 * @package SMCstylus\Blog\Block\Adminhtml\Tag\Edit\Tab
 */
class Post extends AbstractPostSelectionTab
{
    /**
     * Unlike the other taxonomy grids, this one deliberately does not remember
     * its filters between records.
     *
     * @return void
     */
    public function _construct()
    {
        $this->setSaveParametersInSession(false);

        parent::_construct();
    }

    /**
     * The tag being edited.
     *
     * @return Tag
     */
    public function getTag()
    {
        return $this->coreRegistry->registry('smcstylus_blog_tag');
    }

    /**
     * @return Tag
     */
    protected function selectionOwner()
    {
        return $this->getTag();
    }

    /**
     * @return string
     */
    protected function linkTable(): string
    {
        return 'smcstylus_blog_post_tag';
    }

    /**
     * @return string
     */
    protected function linkColumn(): string
    {
        return 'tag_id';
    }

    /**
     * @return string
     */
    protected function submittedSelectionKey(): string
    {
        return 'tag_posts';
    }

    /**
     * @return string
     */
    protected function tabRoute(): string
    {
        return 'smcstylus_blog/tag/posts';
    }
}
