<?php
/**
 * SMCstylus_Blog – the posts a category, tag or topic holds.
 *
 * Category, Tag and Topic each carried the same lazy read of their
 * post-to-position map. Tag's copy had drifted: it tested the cached value for
 * truthiness, so a tag linked to no posts - whose answer is an empty array -
 * went back to the database on every call. Kept once, here.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Concern;

trait PostsPosition
{
    /**
     * Post id => position, read once and kept on the model. An unsaved record
     * has no posts yet.
     *
     * @return array
     */
    public function getPostsPosition()
    {
        if (!$this->getId()) {
            return [];
        }

        if ($this->getData('posts_position') === null) {
            $this->setData('posts_position', (array)$this->getResource()->getPostsPosition($this));
        }

        return (array)$this->getData('posts_position');
    }

    /**
     * Every post in this category, tag or topic, with its position in it,
     * newest first. The web API's "posts of a term" routes read it.
     *
     * @return \SMCstylus\Blog\Model\ResourceModel\Post\Collection
     */
    public function getSelectedPostsCollection()
    {
        $key = $this->getResource()->getIdFieldName();
        // ponytail: the post collection from the object manager, so the three
        // term models need no constructor argument for one rarely used read.
        $posts = \Magento\Framework\App\ObjectManager::getInstance()
            ->create(\SMCstylus\Blog\Model\ResourceModel\Post\Collection::class);
        $posts->join(
            ['term' => $posts->getTable('smcstylus_blog_post_' . substr($key, 0, -3))],
            sprintf('main_table.post_id = term.post_id AND term.%s = %d', $key, (int)$this->getId()),
            ['position']
        );

        return $posts->setOrder('main_table.post_id', 'DESC');
    }
}
