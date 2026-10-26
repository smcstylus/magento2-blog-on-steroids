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

namespace SMCstylus\Blog\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class PostViewFilter implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'all',          'label' => __('Show all (store filtered)')],
            ['value' => 'post_related', 'label' => __('Show only those related to current post')],
        ];
    }
}
