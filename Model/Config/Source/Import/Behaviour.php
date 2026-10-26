<?php
/**
 * SMCstylus_Blog – Model: Data model for Behaviour.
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
 * Class Behaviour
 * @package SMCstylus\Blog\Model\Config\Source\Import
 */
class Behaviour extends AbstractOptionSource
{
    const UPDATE = "update";
    const REPLACE = "replace";
    const DELETE = "delete";


    /**
     * Get options in "key-value" format
     *
     * @return array
     */
    public function toArray()
    {
        return [
            self::UPDATE => __('Add / Update'),
            self::REPLACE => __('Replace'),
            self::DELETE => __('Delete')
        ];
    }
}
