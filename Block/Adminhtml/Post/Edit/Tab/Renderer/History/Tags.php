<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Tags.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History;

/**
 * Class Tags
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History
 */
class Tags extends AbstractHistoryTermsRenderer
{
    /**
     * @return string
     */
    protected function termType(): string
    {
        return 'tag';
    }
}
