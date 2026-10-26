<?php
/**
 * SMCstylus_Blog – Config field: a way through to the key screen.
 *
 * Keys are no longer a configuration value. This renders a button to the
 * screen that manages them, so the setting stays where an administrator looks
 * for it.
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

/**
 * Class ApiKeysLink
 * @package SMCstylus\Blog\Block\Adminhtml\System\Config
 */
class ApiKeysLink extends Field
{
    /**
     * This field stores nothing, so it renders no input.
     *
     * @param AbstractElement $element
     *
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element): string
    {
        return sprintf(
            '<a href="%s" class="action-secondary"><span>%s</span></a>',
            $this->escapeUrl($this->getUrl('smcstylus_blog/apikey/index')),
            $this->escapeHtml(__('Manage keys'))
        );
    }

    /**
     * No scope checkbox and no value column for a field that holds nothing.
     *
     * @param AbstractElement $element
     *
     * @return string
     */
    public function render(AbstractElement $element)
    {
        $element->setInherit(true);

        return parent::render($element);
    }
}
