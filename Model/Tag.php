<?php
/**
 * SMCstylus_Blog – Model: Data model for Tag.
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
use SMCstylus\Blog\Model\Concern\PostsPosition;

/**
 * @method Tag setName($name)
 * @method Tag setDescription($description)
 * @method Tag setEnabled($enabled)
 * @method mixed getName()
 * @method mixed getDescription()
 * @method mixed getEnabled()
 * @method Tag setCreatedAt(string $createdAt)
 * @method string getCreatedAt()
 * @method Tag setUpdatedAt(string $updatedAt)
 * @method string getUpdatedAt()
 * @method Tag setPostsData(array $data)
 * @method array getPostsData()
 * @method Tag setIsChangedPostList(bool $flag)
 * @method bool getIsChangedPostList()
 * @method Tag setAffectedPostIds(array $ids)
 * @method bool getAffectedPostIds()
 */
class Tag extends AbstractModel
{
    use CacheIdentity;
    use PostsPosition;

    const CACHE_TAG = 'smcstylus_blog_tag';

    protected $_cacheTag = 'smcstylus_blog_tag';

    protected $_eventPrefix = 'smcstylus_blog_tag';

    protected function _construct()
    {
        $this->_init(ResourceModel\Tag::class);
    }
}
