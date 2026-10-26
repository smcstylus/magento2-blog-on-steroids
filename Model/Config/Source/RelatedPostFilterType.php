<?php
/**
 * SMCstylus_Blog – Related Posts Filter Type Source.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source;


/**
 * Class RelatedPostFilterType
 * @package SMCstylus\Blog\Model\Config\Source
 */
class RelatedPostFilterType extends AbstractOptionSource
{
    const BY_TOPICS = 1;
    const BY_CATEGORIES = 2;
    const BY_PRODUCTS = 3;


    /**
     * Get options in "key-value" format
     *
     * @return array
     */
    public function toArray()
    {
        return [
            self::BY_TOPICS => __('By Topics'),
            self::BY_CATEGORIES => __('By Categories'),
            self::BY_PRODUCTS => __('By Products')
        ];
    }
}
