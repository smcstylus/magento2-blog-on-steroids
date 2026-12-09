<?php
/**
 * SMCstylus_Blog – Plugin: the blog in Porto's megamenu.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Plugin;

class PortoTopmenu extends AppendsBlogMenu
{
    /**
     * @param \Smartwave\Megamenu\Block\Topmenu $menu
     * @param string $html
     * @return string
     */
    public function afterGetMegamenuHtml($menu, $html)
    {
        return $this->append($menu, $html, 'SMCstylus_Blog::category/topPortoMenu.phtml');
    }
}
