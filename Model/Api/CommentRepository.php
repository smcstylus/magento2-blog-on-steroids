<?php
/**
 * SMCstylus_Blog – the web API for comments.
 *
 * Serves `CommentRepositoryInterface` by handing each call to `BlogRepository`, which holds
 * the logic for every entity.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use SMCstylus\Blog\Api\CommentRepositoryInterface;

class CommentRepository implements CommentRepositoryInterface
{
    public function __construct(private readonly BlogRepository $blog)
    {
    }

    public function getAll()
    {
        return $this->blog->getAllComment();
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        return $this->blog->getCommentList($searchCriteria);
    }

    public function get($commentId)
    {
        return $this->blog->getCommentView($commentId);
    }
}
