<?php
/**
 * SMCstylus_Blog – Plugin: the blog's link in the customer account menu.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Plugin\Customer;

use Magento\Framework\View\Element\Html\Links;
use SMCstylus\Blog\Helper\Data;

/**
 * The account menu carries a link to the author pages. While customers may
 * not be authors, nobody gets it: the pages behind it are closed as well.
 */
class LinkMenu
{
    /**
     * @var Data
     */
    private $helper;

    public function __construct(Data $helper)
    {
        $this->helper = $helper;
    }

    public function afterGetLinks(Links $subject, $links)
    {
        // With customers not allowed to be authors, the link goes for everyone,
        // approved authors included: the pages behind it are closed too.
        if (!$links || $this->helper->getConfigGeneral('customer_approve')) {
            return $links;
        }

        foreach ($links as $key => $link) {
            if ($link->getPath() === 'smcstylus_blog/author/signup') {
                unset($links[$key]);
            }
        }

        return $links;
    }
}
