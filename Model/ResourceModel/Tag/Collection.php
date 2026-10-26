<?php
/**
 * SMCstylus_Blog – Model: Resource model for Collection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel\Tag;

use Magento\Framework\DB\Select;
use SMCstylus\Blog\Model\ResourceModel\AbstractBlogCollection;
use SMCstylus\Blog\Api\Data\SearchResult\TagSearchResultInterface;
use SMCstylus\Blog\Model\Tag;
use SMCstylus\Blog\Model\ResourceModel\Tag as TagResourceModel;

/**
 * Class Collection
 * @package SMCstylus\Blog\Model\ResourceModel\Tag
 */
class Collection extends AbstractBlogCollection implements TagSearchResultInterface
{
    /**
     * ID Field Name
     *
     * @var string
     */
    protected $_idFieldName = 'tag_id';

    /**
     * Event prefix
     *
     * @var string
     */
    protected $_eventPrefix = 'smcstylus_blog_tag_collection';

    /**
     * Event object
     *
     * @var string
     */
    protected $_eventObject = 'tag_collection';

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Tag::class, TagResourceModel::class);
    }



}
