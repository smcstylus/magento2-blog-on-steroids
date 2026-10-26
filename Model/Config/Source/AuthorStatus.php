<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

namespace SMCstylus\Blog\Model\Config\Source;


/**
 * Class AuthorStatus
 * @package SMCstylus\Faqs\Model\Config\Source
 */
class AuthorStatus extends AbstractOptionSource
{

    const PENDING = '0';
    const APPROVED = '1';
    const DISAPPROVED = '2';


    /**
     * Get options in "key-value" format
     *
     * @return array
     */
    public function toArray()
    {
        return [
            self::PENDING => __('Awaiting review'),
            self::APPROVED => __('Approved'),
            self::DISAPPROVED => __('Rejected')
        ];
    }
}
