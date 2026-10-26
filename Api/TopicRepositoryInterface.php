<?php
/**
 * SMCstylus_Blog – the web API for topics.
 *
 * What the web API offers for topics. Each method is one route in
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

interface TopicRepositoryInterface
{
    /**
     * Every topic.
     *
     * @return \SMCstylus\Blog\Api\Data\TopicInterface[]
     */
    public function getAll();

    /**
     * Topics matching search criteria, with paging and a total.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \SMCstylus\Blog\Api\Data\SearchResult\TopicSearchResultInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * One topic.
     *
     * @param string $topicId
     * @return \SMCstylus\Blog\Api\Data\TopicInterface
     */
    public function get($topicId);

    /**
     * Creates a topic.
     *
     * @param \SMCstylus\Blog\Api\Data\TopicInterface $topic
     * @return \SMCstylus\Blog\Api\Data\TopicInterface
     * @throws Exception
     */
    public function create($topic);

    /**
     * Changes a topic.
     *
     * @param string $topicId
     * @param \SMCstylus\Blog\Api\Data\TopicInterface $topic
     * @return \SMCstylus\Blog\Api\Data\TopicInterface
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function update($topicId, $topic);

    /**
     * Deletes a topic.
     *
     * @param string $topicId
     * @return string
     */
    public function delete($topicId);
}
