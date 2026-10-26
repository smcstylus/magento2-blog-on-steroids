<?php
/**
 * SMCstylus_Blog – Model: Data model for RelatedMode.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source;


/**
 * Class Display
 * @package SMCstylus\Blog\Model\Config\Source
 */
class RelatedMode extends AbstractOptionSource
{
    const SLIDER = 1;
    const GRID = 2;


    /**
     * Get options in "key-value" format
     *
     * @return array
     */
    public function toArray()
    {
        return [self::SLIDER => __('Slider'), self::GRID => __('Grid')];
    }
}
