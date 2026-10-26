<?php
/**
 * SMCstylus_Blog – CommentProvider Data Provider.
 *
 * Handles comment count retrieval for posts
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Frontend\DataProvider;

use SMCstylus\Blog\Model\CommentFactory;
use SMCstylus\Blog\Model\Post;

/**
 * Provides comment-related data
 */
class CommentProvider
{
    /**
     * @var CommentFactory
     */
    private CommentFactory $commentFactory;

    public function __construct(CommentFactory $commentFactory)
    {
        $this->commentFactory = $commentFactory;
    }

    /**
     * Get comment count for a post
     *
     * @param Post $post
     * @return int
     */
    public function getCommentCount(Post $post): int
    {
        // Approved comments only, counted in the database: this loaded every
        // row and counted pending and spam ones too.
        return (int)$this->commentFactory->create()->getCollection()
            ->addFieldToFilter('post_id', $post->getId())
            ->addFieldToFilter('status', \SMCstylus\Blog\Model\Config\Source\Comments\Status::APPROVED)
            ->getSize();
    }
}
