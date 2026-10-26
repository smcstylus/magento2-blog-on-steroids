<?php
/**
 * SMCstylus_Blog – Model: Data model for TypeMonth.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source\DateFormat;

use Magento\Framework\Option\ArrayInterface;

/**
 * Class TypeMonth
 * @package SMCstylus\Blog\Model\Config\Source\DateFormat
 */
class TypeMonth implements ArrayInterface
{
    /**
     * The month headings offered for the archive, each shown with today's
     * date as a worked example.
     */
    public const MONTH_FORMATS = ['F , Y', 'Y - m', 'm / Y', 'M  Y'];

    /**
     * Options getter
     *
     * @return array
     */
    public function toOptionArray()
    {
        return array_map(
            static fn($format) => [
                'value' => $format,
                'label' => $format . ' (' . date($format) . ')'
            ],
            self::MONTH_FORMATS
        );
    }
}
