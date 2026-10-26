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

namespace SMCstylus\Blog\Block\Tag;

use Exception;
use Magento\Framework\Exception\NoSuchEntityException;
use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;
use SMCstylus\Blog\Model\ResourceModel\Author\Collection as AuthorCollection;
use SMCstylus\Blog\Model\ResourceModel\Category\Collection as CategoryCollection;
use SMCstylus\Blog\Model\ResourceModel\Tag\Collection as TagCollection;
use SMCstylus\Blog\Model\ResourceModel\Topic\Collection as TopicCollection;
use SMCstylus\Blog\Model\Tag;

/**
 * Class Widget
 * @package SMCstylus\Blog\Block\Tag
 */
class Widget extends Frontend
{
    /**
     * @var TagCollection
     */
    protected $_tagList;

    /** @var array<int, int> */
    private array $postCounts = [];

    /**
     * @return AuthorCollection|CategoryCollection|Collection|TagCollection|TopicCollection|null
     */
    public function getTagList()
    {
        try {
            if (!$this->_tagList) {
                $this->_tagList = $this->helperData->getObjectList(Data::TYPE_TAG);
            }

            return $this->_tagList;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * @param Tag $tag
     *
     * @return string
     */
    public function getTagUrl($tag)
    {
        return $this->helperData->getBlogUrl($tag, Data::TYPE_TAG);
    }


    /**
     * Display style: 'list' or 'cloud'
     */
    public function getTagDisplayStyle(): string
    {
        return (string)$this->helperData->getBlogConfig('sidebar/tag_sidebar/display_style') ?: 'list';
    }

    /**
     * Returns sorted & filtered tag collection based on config.
     * Applies post-view filter if we're on a post page.
     */
    public function getSortedFilteredTagList()
    {
        try {
            $collection = $this->helperData->getObjectList(Data::TYPE_TAG);

            // Post view filter
            $filterMode = (string)$this->helperData->getBlogConfig('sidebar/tag_sidebar/post_view_filter');
            if ($filterMode === 'post_related') {
                $postId = $this->getCurrentPostIdForSidebar();
                if ($postId) {
                    $collection->getSelect()
                        ->join(
                            ['pt' => $collection->getResource()->getTable('smcstylus_blog_post_tag')],
                            'main_table.tag_id = pt.tag_id AND pt.post_id = ' . $postId,
                            []
                        );
                }
            }

            // Sort
            $sort = (string)$this->helperData->getBlogConfig('sidebar/tag_sidebar/sort_order') ?: 'name_asc';
            $this->applySortOrder($collection, $sort, 'tag_id');

            return $collection;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Returns [tag_id => post_count] map for cloud sizing.
     */
    public function getTagPostCounts($tags): array
    {
        $counts = [];
        foreach ($tags as $tag) {
            $tagId = (int)$tag->getId();
            if (!array_key_exists($tagId, $this->postCounts)) {
                try {
                    $tagPost = $this->helperData->getPostCollection(Data::TYPE_TAG, $tagId);
                    $this->postCounts[$tagId] = $tagPost ? (int)$tagPost->getSize() : 0;
                } catch (Exception $e) {
                    $this->postCounts[$tagId] = 0;
                }
            }
            $counts[$tagId] = $this->postCounts[$tagId];
        }
        return $counts;
    }

    /**
     * Compute font size for a tag given its post count and the global min/max.
     */
    public function getCloudFontSize(int $count, int $minCount, int $maxCount): int
    {
        $minSize = (int)($this->helperData->getBlogConfig('sidebar/tag_sidebar/cloud_min_size') ?: 12);
        $maxSize = (int)($this->helperData->getBlogConfig('sidebar/tag_sidebar/cloud_max_size') ?: 32);

        if ($maxCount <= $minCount) {
            return (int)(($minSize + $maxSize) / 2);
        }
        return (int)($minSize + ($maxSize - $minSize) * ($count - $minCount) / ($maxCount - $minCount));
    }

    private function applySortOrder($collection, string $sort, string $idField): void
    {
        switch ($sort) {
            case 'name_asc':
                $collection->setOrder('name', 'ASC');
                break;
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
                // Sort by post count via subquery
                $dir = $sort === 'posts_asc' ? 'ASC' : 'DESC';
                $postTagTable = $collection->getResource()->getTable('smcstylus_blog_post_tag');
                // Published posts only, the ones the counts beside each name show; this
                // counted disabled and unpublished posts too.
                $publishedPosts = $collection->getResource()->getTable('smcstylus_blog_post');
                $collection->getSelect()->joinLeft(
                    ['post_count_sub' => new \Zend_Db_Expr(
                        "(SELECT l.{$idField}, COUNT(*) AS post_count FROM {$postTagTable} l"
                        . " JOIN {$publishedPosts} p ON p.post_id = l.post_id AND p.enabled = 1 AND p.publish_date <= NOW()"
                        . " GROUP BY l.{$idField})"
                    )],
                    "main_table.{$idField} = post_count_sub.{$idField}",
                    ['post_count' => 'COALESCE(post_count_sub.post_count, 0)']
                )->order("post_count {$dir}");
                break;
        }
    }
}
