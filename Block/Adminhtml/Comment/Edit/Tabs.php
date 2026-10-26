<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Tabs.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Comment\Edit;

use SMCstylus\Blog\Block\Adminhtml\AbstractEditTabs;

/**
 * Class Tabs
 * @package SMCstylus\Blog\Block\Adminhtml\Comment\Edit
 */
class Tabs extends AbstractEditTabs
{
    /**
     * @return string
     */
    protected function tabsElementId(): string
    {
        return 'comment_tabs';
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    protected function tabsTitle()
    {
        return __('Comment Information');
    }
}
