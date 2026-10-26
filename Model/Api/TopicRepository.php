<?php
/**
 * SMCstylus_Blog – the web API for topics.
 *
 * Serves `TopicRepositoryInterface` by handing each call to `BlogRepository`, which holds
 * the logic for every entity.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use SMCstylus\Blog\Api\TopicRepositoryInterface;

class TopicRepository implements TopicRepositoryInterface
{
    public function __construct(private readonly BlogRepository $blog)
    {
    }

    public function getAll()
    {
        return $this->blog->getAllTopic();
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        return $this->blog->getTopicList($searchCriteria);
    }

    public function get($topicId)
    {
        return $this->blog->getTopicView($topicId);
    }

    public function create($topic)
    {
        return $this->blog->createTopic($topic);
    }

    public function update($topicId, $topic)
    {
        return $this->blog->updateTopic($topicId, $topic);
    }

    public function delete($topicId)
    {
        return $this->blog->deleteTopic($topicId);
    }
}
