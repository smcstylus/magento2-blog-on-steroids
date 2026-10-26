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

class SortOrder implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'name_asc',   'label' => __('Name (A → Z)')],
            ['value' => 'name_desc',  'label' => __('Name (Z → A)')],
            ['value' => 'date_asc',   'label' => __('Date (oldest first)')],
            ['value' => 'date_desc',  'label' => __('Date (newest first)')],
            ['value' => 'posts_asc',  'label' => __('Post Count (ascending)')],
            ['value' => 'posts_desc', 'label' => __('Post Count (descending)')],
        ];
    }
}
