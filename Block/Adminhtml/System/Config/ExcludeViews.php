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

namespace SMCstylus\Blog\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Store\Model\Store;

/**
 * Links that mark the browser they are opened in as the store's own, one per
 * store view: the admin's session lives on the admin's address, so the
 * storefront cannot tell staff from visitors by itself, and each store's
 * address keeps its own cookies.
 */
class ExcludeViews extends Field
{
    protected function _getElementHtml(AbstractElement $element)
    {
        $links = [];
        foreach ($this->_storeManager->getStores() as $store) {
            /** @var Store $store */
            if (!$store->isActive()) {
                continue;
            }
            $url = rtrim((string)$store->getBaseUrl(), '/') . '/smcstylus_blog/traffic/exclude/';
            $links[] = '<li>' . $this->escapeHtml($store->getName()) . ': '
                . '<a href="' . $this->escapeUrl($url) . '" target="_blank" rel="noopener">' . $this->escapeHtml(__("Don't count my views")) . '</a>'
                . ' &middot; <a href="' . $this->escapeUrl($url . 'undo/1/') . '" target="_blank" rel="noopener">' . $this->escapeHtml(__('Count them again')) . '</a></li>';
        }

        return '<ul class="smcblog-exclude-views">' . implode('', $links) . '</ul>';
    }
}
