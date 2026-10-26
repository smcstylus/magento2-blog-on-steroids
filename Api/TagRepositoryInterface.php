<?php
/**
 * SMCstylus_Blog – the web API for tags.
 *
 * What the web API offers for tags. Each method is one route in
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

interface TagRepositoryInterface
{
    /**
     * Every tag.
     *
     * @return \SMCstylus\Blog\Api\Data\TagInterface[]
     */
    public function getAll();

    /**
     * Tags matching search criteria, with paging and a total.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \SMCstylus\Blog\Api\Data\SearchResult\TagSearchResultInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * One tag.
     *
     * @param string $tagId
     * @return \SMCstylus\Blog\Api\Data\TagInterface
     */
    public function get($tagId);

    /**
     * Creates a tag.
     *
     * @param \SMCstylus\Blog\Api\Data\TagInterface $tag
     * @return \SMCstylus\Blog\Api\Data\TagInterface
     * @throws Exception
     */
    public function create($tag);

    /**
     * Changes a tag.
     *
     * @param string $tagId
     * @param \SMCstylus\Blog\Api\Data\TagInterface $tag
     * @return \SMCstylus\Blog\Api\Data\TagInterface
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function update($tagId, $tag);

    /**
     * Deletes a tag.
     *
     * @param string $tagId
     * @return string
     */
    public function delete($tagId);
}
