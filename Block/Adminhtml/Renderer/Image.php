<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

namespace SMCstylus\Blog\Block\Adminhtml\Renderer;

/**
 * Renderer image for admin form
 * Add media path to url
 *
 * Class Image
 * @package SMCstylus\MainCore\Block\Adminhtml\Renderer
 */
class Image extends \SMCstylus\MainCore\Block\Adminhtml\Renderer\Image
{
    /**
     * @return string
     */
    protected function _getDeleteCheckbox()
    {
        $html = '';

        if ($this->getValue()) {
            $id = $this->_escaper->escapeHtmlAttr($this->getHtmlId() . '_delete');
            $disabled = $this->getDisabled();

            $html = sprintf(
                '<span class="delete-image"><input style="margin: auto;" type="checkbox" name="%s[delete]" value="1" class="checkbox" id="%s"%s/>'
                . '<label for="%s"%s> %s</label>%s</span>',
                $this->_escaper->escapeHtmlAttr((string)$this->getName()),
                $id,
                $disabled ? ' disabled="disabled"' : '',
                $id,
                $disabled ? ' class="disabled"' : '',
                $this->_escaper->escapeHtml(__('Delete Image')),
                $this->_getHiddenInput()
            );
        }

        return $html . '<style>#author_image_image, #post_image_image{ position: relative;top: 6px }</style>';
    }
}
