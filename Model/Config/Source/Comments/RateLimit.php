<?php
/**
 * SMCstylus_Blog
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
 * Rate limit options for native comment submission
 */
class RateLimit extends AbstractOptionSource
{

    /**
     * @return array
     */
    public function toArray()
    {
        return [
            0   => __('Disabled'),
            10  => __('10 seconds'),
            30  => __('30 seconds'),
            60  => __('60 seconds'),
            120 => __('120 seconds'),
        ];
    }
}
