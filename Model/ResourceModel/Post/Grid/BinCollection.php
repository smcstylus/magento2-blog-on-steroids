<?php
/**
 * SMCstylus_Blog – Bin listing collection.
 *
 * The post grid collection, restricted to what sits in the bin.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel\Post\Grid;

class BinCollection extends Collection
{
    /**
     * @var bool
     */
    protected $binOnly = true;
}
