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

namespace SMCstylus\Blog\Block\Sidebar;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\Blog\Helper\Data;

class Wishlist extends Template
{
    protected $helperData;

    public function __construct(
        Context $context,
        Data $helperData,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->helperData = $helperData;
    }

    public function isEnabled()
    {
        return (bool)$this->helperData->getBlogConfig('sidebar/wishlist_sidebar/enable_wishlist');
    }

    public function getTitle()
    {
        return $this->helperData->getBlogConfig('sidebar/wishlist_sidebar/title_wishlist') ?: __('My Wishlist');
    }

    public function getEmptyText()
    {
        return $this->helperData->getBlogConfig('sidebar/wishlist_sidebar/empty_text_wishlist') ?: __('Wishlist is empty');
    }

    public function getButtonText()
    {
        return $this->helperData->getBlogConfig('sidebar/wishlist_sidebar/button_text_wishlist') ?: __('View Wishlist');
    }

    public function getWishlistUrl()
    {
        return $this->getUrl('wishlist');
    }
}
