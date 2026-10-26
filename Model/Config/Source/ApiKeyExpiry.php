<?php
/**
 * SMCstylus_Blog – Source: how long a REST API key lasts.
 *
 * The same choices the large services offer, in days. Zero means the key does
 * not expire, which is convenient and is the option worth thinking twice
 * about: a key that never expires is a credential that outlives whoever knew
 * about it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source;

use Magento\Framework\Option\ArrayInterface;

/**
 * Class ApiKeyExpiry
 * @package SMCstylus\Blog\Model\Config\Source
 */
class ApiKeyExpiry implements ArrayInterface
{
    /**
     * Chosen instead of a number of days, to name an exact date.
     */
    public const CUSTOM = 'custom';

    /**
     * A key that does not expire.
     */
    public const NEVER = '0';

    /**
     * @return array
     */
    public function toArray()
    {
        return [
            '7' => __('7 days'),
            '30' => __('30 days'),
            '60' => __('60 days'),
            '90' => __('90 days'),
            '365' => __('1 year'),
            self::CUSTOM => __('Custom date'),
            self::NEVER => __('No expiration')
        ];
    }

    /**
     * @return array
     */
    public function toOptionArray()
    {
        $options = [];

        foreach ($this->toArray() as $value => $label) {
            // Cast, because PHP turns a numeric array key into an integer and a
            // select's values should all be of one kind.
            $options[] = ['value' => (string)$value, 'label' => $label];
        }

        return $options;
    }

    /**
     * The moment a key chosen with this option stops working.
     *
     * @param string $choice days, 'custom' or '0'
     * @param string|null $customDate used only when the choice is 'custom'
     *
     * @return string|null null when it never expires
     */
    public function resolve($choice, $customDate = null)
    {
        $choice = (string)$choice;

        if ($choice === self::CUSTOM) {
            $date = strtotime((string)$customDate);

            return $date ? gmdate('Y-m-d H:i:s', $date) : null;
        }

        $days = (int)$choice;

        if ($days < 1) {
            return null;
        }

        return gmdate('Y-m-d H:i:s', strtotime('+' . $days . ' days'));
    }
}
