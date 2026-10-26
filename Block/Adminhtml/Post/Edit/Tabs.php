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

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit;

use SMCstylus\Blog\Block\Adminhtml\AbstractEditTabs;

class Tabs extends AbstractEditTabs
{
    protected function tabsElementId(): string
    {
        return 'post_tabs';
    }

    /**
     * None: the "Post Information" bar above the tab list added nothing, and
     * without it the three columns start at the same height.
     */
    protected function tabsTitle()
    {
        return null;
    }
}
