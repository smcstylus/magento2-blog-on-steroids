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

namespace SMCstylus\Blog\Model\Config\Source\Comments;

use SMCstylus\Blog\Model\Config\Source\AbstractOptionSource;

/**
 * Class Type
 * @package SMCstylus\Blog\Model\Config\Source\Comments
 */
class Type extends AbstractOptionSource
{
    const DEFAULT_COMMENT = 1;
    const DISQUS = 3;
    const DISABLE = 4;


    /**
     * Get options in "key-value" format
     *
     * @return array
     */
    public function toArray()
    {
        return [
            self::DEFAULT_COMMENT => __('Default Comment'),
            self::DISQUS => __('Disqus Comment'),
            self::DISABLE => __('Disable Completely')
        ];
    }
}
