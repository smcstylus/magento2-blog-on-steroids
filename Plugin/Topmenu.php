<?php
/**
 * SMCstylus_Blog – Plugin: the blog in Magento's top menu.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Plugin;

class Topmenu extends AppendsBlogMenu
{
    /**
     * @param \Magento\Theme\Block\Html\Topmenu $menu
     * @param string $html
     * @return string
     */
    public function afterGetHtml($menu, $html)
    {
        return $this->append($menu, $html, 'SMCstylus_Blog::category/topmenu.phtml');
    }
}
