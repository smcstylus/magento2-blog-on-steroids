<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Categories.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History;

/**
 * Class Categories
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History
 */
class Categories extends AbstractHistoryTermsRenderer
{
    /**
     * @return string
     */
    protected function termType(): string
    {
        return 'category';
    }
}
