<?php
/**
 * SMCstylus_Blog – Model: Data model for Type.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source\Import;

use SMCstylus\Blog\Model\Config\Source\AbstractOptionSource;

/**
 * Class Type
 * @package SMCstylus\Blog\Model\Config\Source\Import
 */
class Type extends AbstractOptionSource
{
    const WORDPRESS = "wordpress";
    const AHEADWORK = "aheadworksm1";
    const MAGEFAN = "magefan";
    const MAGEPLAZA = "mageplaza_better_blog";


    /**
     * Get options in "key-value" format
     *
     * @return array
     */
    public function toArray()
    {
        return [
            "" => __('-- Please Select --'),
            self::WORDPRESS => __('WordPress'),
            self::AHEADWORK => __('AheadWorks Blog [Magento 1]'),
            self::MAGEFAN => __('MageFan Blog [Magento 2]'),
            self::MAGEPLAZA => __('Mageplaza Better Blog [Magento 2]')
        ];
    }
}
