<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Widget.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Topic;

use Exception;
use SMCstylus\Blog\Model\ResourceModel\Author\Collection as AuthorCollection;
use SMCstylus\Blog\Model\ResourceModel\Category\Collection as CategoryCollection;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;
use SMCstylus\Blog\Model\ResourceModel\Tag\Collection as TagCollection;
use SMCstylus\Blog\Model\ResourceModel\Topic\Collection as TopicCollection;
use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Topic;

/**
 * Class Widget
 * @package SMCstylus\Blog\Block\Topic
 */
class Widget extends Frontend
{
    /** @var array<int, int> */
    private array $postCounts = [];

    /**
     * @return AuthorCollection|CategoryCollection|Collection|TagCollection|TopicCollection|null
     */
    public function getTopicList()
    {
        try {
            return $this->helperData->getObjectList(Data::TYPE_TOPIC);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * @param Topic $topic
     * @return string
     */
    public function getTopicUrl($topic)
    {
        return $this->helperData->getBlogUrl($topic, Data::TYPE_TOPIC);
    }

    /**
     * @param iterable $topics
     * @return array<int, int>
     */
    public function getTopicPostCounts(iterable $topics): array
    {
        $counts = [];
        foreach ($topics as $topic) {
            $topicId = (int)$topic->getId();
            if (!array_key_exists($topicId, $this->postCounts)) {
                try {
                    $posts = $this->helperData->getPostCollection(Data::TYPE_TOPIC, $topicId);
                    $this->postCounts[$topicId] = $posts ? (int)$posts->getSize() : 0;
                } catch (Exception $e) {
                    $this->postCounts[$topicId] = 0;
                }
            }
            $counts[$topicId] = $this->postCounts[$topicId];
        }

        return $counts;
    }

    /**
     * Returns sorted & filtered topic collection based on config.
     */
    public function getSortedFilteredTopicList()
    {
        try {
            $collection = $this->helperData->getObjectList(Data::TYPE_TOPIC);

            // Post view filter
            $filterMode = (string)$this->helperData->getBlogConfig('sidebar/topic_sidebar/post_view_filter');
            if ($filterMode === 'post_related') {
                $postId = $this->getCurrentPostIdForSidebar();
                if ($postId) {
                    $collection->getSelect()
                        ->join(
                            ['pt' => $collection->getResource()->getTable('smcstylus_blog_post_topic')],
                            'main_table.topic_id = pt.topic_id AND pt.post_id = ' . $postId,
                            []
                        );
                }
            }

            // Sort
            $sort = (string)$this->helperData->getBlogConfig('sidebar/topic_sidebar/sort_order') ?: 'name_asc';
            switch ($sort) {
                case 'name_desc':
                    $collection->setOrder('name', 'DESC');
                    break;
                case 'date_asc':
                    $collection->setOrder('created_at', 'ASC');
                    break;
                case 'date_desc':
                    $collection->setOrder('created_at', 'DESC');
                    break;
                case 'posts_asc':
                case 'posts_desc':
                    $dir = $sort === 'posts_asc' ? 'ASC' : 'DESC';
                    $table = $collection->getResource()->getTable('smcstylus_blog_post_topic');
                    // Published posts only, the ones the counts beside each name show; this
                    // counted disabled and unpublished posts too.
                    $publishedPosts = $collection->getResource()->getTable('smcstylus_blog_post');
                    $collection->getSelect()->joinLeft(
                        ['pc_sub' => new \Zend_Db_Expr(
                            "(SELECT l.topic_id, COUNT(*) AS post_count FROM {$table} l"
                            . " JOIN {$publishedPosts} p ON p.post_id = l.post_id AND p.enabled = 1 AND p.publish_date <= NOW()"
                            . " GROUP BY l.topic_id)"
                        )],
                        'main_table.topic_id = pc_sub.topic_id',
                        ['post_count' => 'COALESCE(pc_sub.post_count, 0)']
                    )->order("post_count {$dir}");
                    break;
                default:
                    $collection->setOrder('name', 'ASC');
            }

            return $collection;
        } catch (Exception $e) {
            return null;
        }
    }
}
