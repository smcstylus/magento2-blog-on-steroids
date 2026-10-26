<?php
/**
 * SMCstylus_Blog – the web API for comments.
 *
 * What the web API offers for comments. Each method is one route in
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

interface CommentRepositoryInterface
{
    /**
     * Every comment.
     *
     * @return \SMCstylus\Blog\Api\Data\CommentInterface[]
     */
    public function getAll();

    /**
     * Comments matching search criteria, with paging and a total.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \SMCstylus\Blog\Api\Data\SearchResult\CommentSearchResultInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * One comment.
     *
     * @param string $commentId
     * @return \SMCstylus\Blog\Api\Data\CommentInterface
     */
    public function get($commentId);
}
