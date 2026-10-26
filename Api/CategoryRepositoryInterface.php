<?php
/**
 * SMCstylus_Blog – the web API for categories.
 *
 * What the web API offers for categories. Each method is one route in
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

interface CategoryRepositoryInterface
{
    /**
     * Every category.
     *
     * @return \SMCstylus\Blog\Api\Data\CategoryInterface[]
     */
    public function getAll();

    /**
     * Categories matching search criteria, with paging and a total.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \SMCstylus\Blog\Api\Data\SearchResult\CategorySearchResultInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * One category.
     *
     * @param string $categoryId
     * @return \SMCstylus\Blog\Api\Data\CategoryInterface
     */
    public function get($categoryId);

    /**
     * The categories a post is filed under.
     *
     * @param string $postId
     * @return \SMCstylus\Blog\Api\Data\CategoryInterface[]
     */
    public function getByPostId($postId);

    /**
     * Creates a category.
     *
     * @param \SMCstylus\Blog\Api\Data\CategoryInterface $category
     * @return \SMCstylus\Blog\Api\Data\CategoryInterface
     * @throws Exception
     */
    public function create($category);

    /**
     * Changes a category.
     *
     * @param string $categoryId
     * @param \SMCstylus\Blog\Api\Data\CategoryInterface $category
     * @return \SMCstylus\Blog\Api\Data\CategoryInterface
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function update($categoryId, $category);

    /**
     * Deletes a category.
     *
     * @param string $categoryId
     * @return string
     */
    public function delete($categoryId);
}
