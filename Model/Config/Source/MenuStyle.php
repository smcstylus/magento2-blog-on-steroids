<?php
/**
 * SMCstylus_Blog – Menu Style Source Model.
 *
 * Provides options for Blog menu display style in top navigation.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

namespace SMCstylus\Blog\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class MenuStyle implements OptionSourceInterface
{
    const LINK_ONLY = '1';
    const LINK_WITH_CATEGORIES = '0';

    /**
     * Get available menu styles
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => self::LINK_WITH_CATEGORIES, 'label' => __('Link with Categories Dropdown')],
            ['value' => self::LINK_ONLY, 'label' => __('Link Only (No Dropdown)')],
        ];
    }

    /**
     * Get array of all available menu styles
     *
     * @return array
     */
    public function toArray()
    {
        return [
            self::LINK_WITH_CATEGORIES => __('Link with Categories Dropdown'),
            self::LINK_ONLY => __('Link Only (No Dropdown)'),
        ];
    }
}
