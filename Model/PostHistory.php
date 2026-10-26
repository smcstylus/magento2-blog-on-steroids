<?php
/**
 * SMCstylus_Blog – Model: Data model for PostHistory.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model;

use Magento\Framework\Model\AbstractModel;
use SMCstylus\Blog\Helper\Data;

/**
 * Class PostLike
 * @package SMCstylus\Blog\Model
 */
class PostHistory extends AbstractModel
{
    /**
     * Cache tag
     *
     * @var string
     */
    const CACHE_TAG = 'smcstylus_blog_post_history';

    /**
     * Cache tag
     *
     * @var string
     */
    protected $_cacheTag = 'smcstylus_blog_post_history';

    /**
     * Event prefix
     *
     * @var string
     */
    protected $_eventPrefix = 'smcstylus_blog_post_history';

    /**
     * @var string
     */
    protected $_idFieldName = 'like_id';

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(ResourceModel\PostHistory::class);
    }

    /**
     * @return array
     */
    public function getIdentities()
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }



    /**
     * Prunes a post's revisions down to the original plus the newest
     * $keepRecent ones, and reports how many were removed.
     *
     * The oldest revision is deliberately never removed: it is the baseline a
     * post can always be taken back to, however many times it has been edited
     * since. Everything between that baseline and the recent window is what
     * gets dropped.
     *
     * @param int $postId
     * @param int $keepRecent
     *
     * @return int number of revisions removed
     */
    public function trimHistory($postId, $keepRecent)
    {
        $keepRecent = max(1, (int)$keepRecent);

        $revisions = $this->getCollection()->addFieldToFilter('post_id', $postId);
        $revisions->getSelect()->order('history_id ASC');

        $ordered = array_values($revisions->getItems());
        $surplus = array_slice($ordered, 1, max(0, count($ordered) - 1 - $keepRecent));

        foreach ($surplus as $revision) {
            $revision->delete();
        }

        return count($surplus);
    }

    /**
     * @return array|mixed
     */
    public function getProductsPosition()
    {
        // Product id => position. A revision stores what the post form sent,
        // `{"3795":{"position":"1"}}`, but a post imported from JSON carries
        // the post's own shape, `{"3795":"1"}`, and reading `['position']` off
        // a string threw a TypeError. Either shape is read; nothing stored
        // reads as no products.
        $positions = [];

        foreach ((array)Data::jsonDecode((string)$this->getProductIds() ?: '[]') as $productId => $entry) {
            $positions[$productId] = is_array($entry) ? ($entry['position'] ?? '0') : (string)$entry;
        }

        return $positions;
    }
}
