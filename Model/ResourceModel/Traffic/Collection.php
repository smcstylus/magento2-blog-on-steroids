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

namespace SMCstylus\Blog\Model\ResourceModel\Traffic;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\Blog\Model\Traffic;
use SMCstylus\Blog\Model\ResourceModel\Traffic as TrafficResourceModel;

/**
 * Class Collection
 * @package SMCstylus\Blog\Model\ResourceModel\Traffic
 */
class Collection extends AbstractCollection
{
    /**
     * Define model & resource model
     */
    protected function _construct()
    {
        $this->_init(Traffic::class, TrafficResourceModel::class);
    }
}
