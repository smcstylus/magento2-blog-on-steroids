<?php
/**
 * SMCstylus_Blog – Model: Data model for Comment.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model;

use Magento\Framework\Model\AbstractModel;
use SMCstylus\Blog\Model\Concern\CacheIdentity;

/**
 * Class Comment
 * @package SMCstylus\Blog\Model
 */
class Comment extends AbstractModel
{
    use CacheIdentity;

    const CACHE_TAG = 'smcstylus_blog_comment';

    protected $_cacheTag = 'smcstylus_blog_comment';

    protected $_eventPrefix = 'smcstylus_blog_comment';

    protected $_idFieldName = 'comment_id';

    protected function _construct()
    {
        $this->_init(ResourceModel\Comment::class);
    }
}
