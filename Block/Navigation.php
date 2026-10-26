<?php
/**
 * SMCstylus_Blog – Block: the links beside the author pages.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block;

use Magento\Framework\View\Element\Html\Links;

/**
 * The layout lists the links in any order and gives each a `sortOrder`;
 * they show lowest first. (Magento's customer account navigation sorts the
 * other way, and only links of its own kind.)
 */
class Navigation extends Links
{
    public function getLinks()
    {
        $links = parent::getLinks();
        usort($links, static fn($a, $b) => (int)$a->getData('sortOrder') <=> (int)$b->getData('sortOrder'));

        return $links;
    }
}
