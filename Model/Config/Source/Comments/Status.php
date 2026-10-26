<?php
/**
 * SMCstylus_Blog – Model: Data model for Status.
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
 * Class Status
 * @package SMCstylus\Blog\Model\Config\Source\Comments
 */
class Status extends AbstractOptionSource
{
    const APPROVED = 1;
    const SPAM = 2;
    const PENDING = 3;


    /**
     * Get options in "key-value" format
     *
     * @return array
     */
    public function toArray()
    {
        return [
            self::APPROVED => __('Approved'),
            self::PENDING => __('Awaiting review'),
            self::SPAM => __('Marked as spam')
        ];
    }
}
