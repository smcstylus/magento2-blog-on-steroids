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

namespace SMCstylus\Blog\Block\Adminhtml\Category\Edit\Tab;

use SMCstylus\Blog\Block\Adminhtml\AbstractPostSelectionTab;
use SMCstylus\Blog\Model\Category;

/**
 * Class Post
 * @package SMCstylus\Blog\Block\Adminhtml\Category\Edit\Tab
 */
class Post extends AbstractPostSelectionTab
{
    /**
     * The category being edited. Categories are registered under the bare
     * `category` key rather than the `smcstylus_blog_*` convention.
     *
     * @return Category
     */
    public function getCategory()
    {
        return $this->coreRegistry->registry('category');
    }

    /**
     * @return Category
     */
    protected function selectionOwner()
    {
        return $this->getCategory();
    }

    /**
     * @return string
     */
    protected function linkTable(): string
    {
        return 'smcstylus_blog_post_category';
    }

    /**
     * @return string
     */
    protected function linkColumn(): string
    {
        return 'category_id';
    }

    /**
     * @return string
     */
    protected function submittedSelectionKey(): string
    {
        return 'category_posts';
    }

    /**
     * @return string
     */
    protected function tabRoute(): string
    {
        return 'smcstylus_blog/category/posts';
    }
}
