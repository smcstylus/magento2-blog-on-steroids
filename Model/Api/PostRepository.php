<?php
/**
 * SMCstylus_Blog – the web API for posts.
 *
 * Serves `PostRepositoryInterface` by handing each call to `BlogRepository`, which holds
 * the logic for every entity.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use SMCstylus\Blog\Api\PostRepositoryInterface;

class PostRepository implements PostRepositoryInterface
{
    public function __construct(private readonly BlogRepository $blog)
    {
    }

    public function getAll()
    {
        return $this->blog->getAllPost();
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        return $this->blog->getPostList($searchCriteria);
    }

    public function get($postId)
    {
        return $this->blog->getPostView($postId);
    }

    public function create($post)
    {
        return $this->blog->createPost($post);
    }

    public function update($postId, $post)
    {
        return $this->blog->updatePost($postId, $post);
    }

    public function delete($postId)
    {
        return $this->blog->deletePost($postId);
    }

    public function getByAuthorName($authorName)
    {
        return $this->blog->getPostViewByAuthorName($authorName);
    }

    public function getByAuthorId($authorId)
    {
        return $this->blog->getPostViewByAuthorId($authorId);
    }

    public function getByTagName($tagName)
    {
        return $this->blog->getPostByTagName($tagName);
    }

    public function getByTopic($topicId)
    {
        return $this->blog->getPostsByTopic($topicId);
    }

    public function getByCategoryId($categoryId)
    {
        return $this->blog->getPostsByCategoryId($categoryId);
    }

    public function getByCategoryKey($categoryKey)
    {
        return $this->blog->getPostsByCategory($categoryKey);
    }

    public function getByMonth($monthly, $year)
    {
        return $this->blog->getPostMonthlyArchive($monthly, $year);
    }

    public function getComments($postId)
    {
        return $this->blog->getPostComment($postId);
    }

    public function addComment($postId, $commentData)
    {
        return $this->blog->addCommentInPost($postId, $commentData);
    }

    public function getLikeCount($postId)
    {
        return $this->blog->getPostLike($postId);
    }

    public function getProducts($postId)
    {
        return $this->blog->getProductByPost($postId);
    }

    public function getRelated($postId)
    {
        return $this->blog->getPostRelated($postId);
    }
}
