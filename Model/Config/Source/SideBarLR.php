<?php
/**
 * SMCstylus_Blog – Model: Data model for SideBarLR.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source;


/**
 * Class SideBarLR
 * @package SMCstylus\Blog\Model\Config\Source
 */
class SideBarLR extends AbstractOptionSource
{
    const LEFT = '2columns-left';
    const RIGHT = '2columns-right';


    /**
     * Get options in "key-value" format
     *
     * @return array
     */
    public function toArray()
    {
        return [
            self::LEFT => __('Left'),
            self::RIGHT => __('Right')
        ];
    }
}
