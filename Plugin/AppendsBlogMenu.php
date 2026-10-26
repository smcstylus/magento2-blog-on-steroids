<?php
/**
 * SMCstylus_Blog – Plugin: the blog in the store's top menu.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Plugin;

use Magento\Framework\View\Element\AbstractBlock;
use SMCstylus\Blog\Block\Category\Menu;
use SMCstylus\Blog\Helper\Data;

/**
 * Magento's menu and Porto's megamenu each render the top menu through a
 * method of their own; one plugin per menu appends the blog's categories to
 * what it rendered, while the blog and its top links are on.
 *
 * They stay separate classes: a plugin on Magento's menu is inherited by the
 * menus that extend it, so one class answering both methods would append the
 * blog twice.
 */
abstract class AppendsBlogMenu
{
    /**
     * @var Data
     */
    private $helper;

    public function __construct(Data $helper)
    {
        $this->helper = $helper;
    }

    protected function append(AbstractBlock $menu, $html, string $template)
    {
        if (!$this->helper->isEnabled() || !$this->helper->getBlogConfig('display/toplinks')) {
            return $html;
        }

        return $html . $menu->getLayout()->createBlock(Menu::class)->setTemplate($template)->toHtml();
    }
}
