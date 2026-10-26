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

namespace SMCstylus\Blog\Model\ResourceModel\Topic;

use Magento\Framework\DB\Select;
use SMCstylus\Blog\Model\ResourceModel\AbstractBlogCollection;
use SMCstylus\Blog\Api\Data\SearchResult\TopicSearchResultInterface;
use SMCstylus\Blog\Model\Topic;
use SMCstylus\Blog\Model\ResourceModel\Topic as TopicResourceModel;

/**
 * Class Collection
 * @package SMCstylus\Blog\Model\ResourceModel\Topic
 */
class Collection extends AbstractBlogCollection implements TopicSearchResultInterface
{
    /**
     * ID Field Name
     *
     * @var string
     */
    protected $_idFieldName = 'topic_id';

    /**
     * Event prefix
     *
     * @var string
     */
    protected $_eventPrefix = 'smcstylus_blog_topic_collection';

    /**
     * Event object
     *
     * @var string
     */
    protected $_eventObject = 'topic_collection';

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Topic::class, TopicResourceModel::class);
    }



}
