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

namespace SMCstylus\Blog\Model\Config\Source\DateFormat;

use Magento\Framework\Option\ArrayInterface;

/**
 * Class Type
 * @package SMCstylus\Blog\Model\Config\Source\DateFormat
 */
class Type implements ArrayInterface
{
    /**
     * Options getter
     *
     * @return array
     */

    public function toOptionArray()
    {
        $dateArray = [];
        $type = [
            'short'  => __('Short'),
            'medium' => __('Medium'),
            'long'   => __('Long'),
            'full'   => __('Full'),
            'F j, Y',
            'Y-m-d',
            'm/d/Y',
            'd/m/Y',
            'F j, Y g:i a',
            'F j, Y g:i A',
            'Y-m-d g:i a',
            'Y-m-d g:i A',
            'd/m/Y g:i a',
            'd/m/Y g:i A',
            'm/d/Y H:i',
            'd/m/Y H:i',
            'custom' => __('Custom'),
        ];
        foreach ($type as $value => $label) {
            if (is_int($value)) {
                $value = $label;
                $label = $label . ' (' . date($label) . ')';
            }
            $dateArray[] = [
                'value' => $value,
                'label' => $label
            ];
        }

        return $dateArray;
    }
}
