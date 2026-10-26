<?php
/**
 * SMCstylus_Blog – Model: Data model for PostLike.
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
 * Class PostLike
 * @package SMCstylus\Blog\Model
 */
class PostLike extends AbstractModel
{
    use CacheIdentity;

    const CACHE_TAG = 'smcstylus_blog_post_like';

    protected $_cacheTag = 'smcstylus_blog_post_like';

    protected $_eventPrefix = 'smcstylus_blog_post_like';

    protected $_idFieldName = 'like_id';

    protected function _construct()
    {
        $this->_init(ResourceModel\PostLike::class);
    }
}
