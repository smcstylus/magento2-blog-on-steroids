<?php
/**
 * SMCstylus_Blog – the web API for posts.
 *
 * What the web API offers for posts. Each method is one route in
 * `etc/webapi.xml`; the addresses are unchanged from when they all hung off a
 * single 46-method interface, so a caller sees no difference.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api;

interface PostRepositoryInterface
{
    /**
     * Every post.
     *
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     */
    public function getAll();

    /**
     * Posts matching search criteria, with paging and a total.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \SMCstylus\Blog\Api\Data\SearchResult\PostSearchResultInterface
     * @throws NoSuchEntityException
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * One post.
     *
     * @param string $postId
     * @return \SMCstylus\Blog\Api\Data\PostInterface
     * @throws Exception
     */
    public function get($postId);

    /**
     * Creates a post.
     *
     * @param \SMCstylus\Blog\Api\Data\PostInterface $post
     * @return \SMCstylus\Blog\Api\Data\PostInterface
     * @throws Exception
     */
    public function create($post);

    /**
     * Changes a post.
     *
     * @param string $postId
     * @param \SMCstylus\Blog\Api\Data\PostInterface $post
     * @return \SMCstylus\Blog\Api\Data\PostInterface
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function update($postId, $post);

    /**
     * Deletes a post for good.
     *
     * @param string $postId
     * @return string
     */
    public function delete($postId);

    /**
     * The posts of the author with this name.
     *
     * @param string $authorName
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     */
    public function getByAuthorName($authorName);

    /**
     * The posts of one author.
     *
     * @param string $authorId
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     */
    public function getByAuthorId($authorId);

    /**
     * The posts carrying the tag with this name.
     *
     * @param string $tagName
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     */
    public function getByTagName($tagName);

    /**
     * The posts in one topic.
     *
     * @param string $topicId
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     */
    public function getByTopic($topicId);

    /**
     * The posts filed under one category.
     *
     * @param string $categoryId
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     */
    public function getByCategoryId($categoryId);

    /**
     * The posts filed under the category with this url key.
     *
     * @param string $categoryKey
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     */
    public function getByCategoryKey($categoryKey);

    /**
     * The posts published in one month.
     *
     * @param string $monthly
     * @param string $year
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     */
    public function getByMonth($monthly, $year);

    /**
     * The comments left on a post.
     *
     * @param string $postId
     * @return \SMCstylus\Blog\Api\Data\CommentInterface[]
     */
    public function getComments($postId);

    /**
     * Leaves a comment on a post.
     *
     * @param string $postId
     * @param \SMCstylus\Blog\Api\Data\CommentInterface $commentData
     * @return \SMCstylus\Blog\Api\Data\CommentInterface
     * @throws Exception
     */
    public function addComment($postId, $commentData);

    /**
     * How many likes a post has.
     *
     * @param string $postId
     * @return string
     */
    public function getLikeCount($postId);

    /**
     * The products linked to a post.
     *
     * @param string $postId
     * @return \Magento\Catalog\Api\Data\ProductInterface[]
     */
    public function getProducts($postId);

    /**
     * The posts related to one post.
     *
     * @param string $postId
     * @return \SMCstylus\Blog\Api\Data\PostInterface[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getRelated($postId);
}
