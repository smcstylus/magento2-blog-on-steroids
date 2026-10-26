<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Number.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Widget;

use Magento\Backend\Block\Widget\Grid\Column;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * Class Number
 * @package SMCstylus\Blog\Block\Adminhtml\Widget
 */
class Number extends Column
{
    /**
     * @param AbstractElement $element
     *
     * @return AbstractElement
     */
    public function prepareElementHtml(AbstractElement $element)
    {
        // Escaped: the value was written into the attribute as it stood, so a
        // quote in it closed the attribute and the rest became markup.
        $element->setData('after_element_html', sprintf(
            '<input type="text" name="%s" id="%s" class="input-text admin__control-text required-entry _required validate-digits" value="%s">',
            $this->escapeHtmlAttr((string)$element->getName()),
            $this->escapeHtmlAttr((string)$element->getId()),
            $this->escapeHtmlAttr((string)$element->getValue())
        ));
        $element->setData('value', '');

        return $element;
    }
}
