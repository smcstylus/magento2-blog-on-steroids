<?php
/**
 * SMCstylus_Blog – Model: Data model for DisplayOrder.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source;

use Magento\Framework\Option\ArrayInterface;

/**
 * Class DisplayOrder
 * @package SMCstylus\Blog\Model\Config\Source
 */
class DisplayOrder implements ArrayInterface
{
    /**
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => 'product_recent_related', 'label' => __('Related Products > Recent Posts > Related Posts')],
            ['value' => 'recent_related_product', 'label' => __('Recent Posts > Related Posts > Related Products')],
            ['value' => 'related_recent_product', 'label' => __('Related Posts > Recent Posts > Related Products')],
            ['value' => 'product_related_recent', 'label' => __('Related Products > Related Posts > Recent Posts')],
        ];
    }
}
