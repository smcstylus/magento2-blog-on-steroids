<?php
/**
 * SMCstylus_Blog – Model: shared base for the configuration option sources.
 *
 * Magento asks a configuration source for its options as a list of
 * `['value' => ..., 'label' => ...]` pairs, while it is far easier to write and
 * read them as a `value => label` map. Thirteen sources each carried their own
 * copy of the loop that converts one into the other; this base does it once and
 * asks a subclass only for the map.
 *
 * `toOptionArray()` keeps its name because `Magento\Framework\Option\
 * ArrayInterface` requires it and `system.xml` reaches every one of these
 * classes through it.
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
 * Class AbstractOptionSource
 * @package SMCstylus\Blog\Model\Config\Source
 */
abstract class AbstractOptionSource implements ArrayInterface
{
    /**
     * The options in the shape Magento's configuration fields expect.
     *
     * @return array
     */
    public function toOptionArray()
    {
        $labels = $this->toArray();

        return array_map(
            static function ($value, $label) {
                return ['value' => $value, 'label' => $label];
            },
            array_keys($labels),
            array_values($labels)
        );
    }

    /**
     * This source's options, as a value => label map.
     *
     * @return array
     */
    abstract public function toArray();
}
