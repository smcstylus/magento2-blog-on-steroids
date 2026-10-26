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

class SettingsTransfer extends Field
{
    /**
     * The field carries its own styling, the way it already carries its own
     * script.
     *
     * `admin-modern.css` is added by the Blog's own layouts, and
     * `Stores > Configuration` is not one of them: rules written there never
     * reached this field, so the label rendered as bare text and the browser's
     * file control stayed on screen beside it. Loading the whole stylesheet on
     * every configuration page in the installation to style one field would be
     * a worse trade than these few rules.
     */
    private const STYLE = <<<'CSS'
.smc-settings-transfer{display:flex;flex-direction:column;align-items:flex-start;gap:16px}
.smc-settings-transfer__row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.smc-settings-transfer label.action-secondary{margin:0;cursor:pointer}
.smc-settings-transfer__file{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
.smc-settings-transfer__file:focus+.smc-settings-transfer__name,.smc-settings-transfer__file:focus-visible+.smc-settings-transfer__name{outline:2px solid #007bdb;outline-offset:2px}
.smc-settings-transfer__name{color:#666;font-style:italic}
CSS;

    protected function _getElementHtml(AbstractElement $element): string
    {
        $fileId = $element->getHtmlId() . '-file';
        $buttonId = $element->getHtmlId() . '-import';
        $exportUrl = $this->getUrl('smcstylus_blog/settings/export');
        $importUrl = $this->getUrl('smcstylus_blog/settings/import');

        $nameId = $element->getHtmlId() . '-name';

        // Three rows, one control each, all starting at the same left edge.
        // The browser's own file control looks nothing like the buttons either
        // side of it, so the input is hidden behind a label carrying the same
        // class the other two use; `for` keeps it reachable from the keyboard.
        $html = '<style>' . self::STYLE . '</style>';
        $html .= '<div class="smc-settings-transfer">';

        $html .= '<div class="smc-settings-transfer__row">';
        $html .= '<a class="action-secondary" href="' . $this->escapeUrl($exportUrl) . '"><span>'
            . __('Export all Blog settings') . '</span></a>';
        $html .= '</div>';

        $html .= '<div class="smc-settings-transfer__row">';
        $html .= '<label class="action-secondary" for="' . $this->escapeHtmlAttr($fileId) . '"><span>'
            . __('Choose file') . '</span></label>';
        $html .= '<input id="' . $this->escapeHtmlAttr($fileId) . '" type="file" accept="application/json,.json"'
            . ' class="smc-settings-transfer__file">';
        $html .= '<span class="smc-settings-transfer__name" id="' . $this->escapeHtmlAttr($nameId) . '">'
            . __('No file chosen') . '</span>';
        $html .= '</div>';

        $html .= '<div class="smc-settings-transfer__row">';
        $html .= '<button type="button" id="' . $this->escapeHtmlAttr($buttonId) . '" class="action-secondary"'
            . ' data-import-url="' . $this->escapeUrl($importUrl) . '"><span>'
            . __('Import and replace settings') . '</span></button>';
        $html .= '</div>';

        $html .= '</div>';
        // With the native control hidden there is nothing to say which file is
        // chosen, so the label beside it does.
        $html .= '<script>require(["jquery"],function($){$("#' . $this->escapeJs($fileId) . '").on("change",function(){$("#' . $this->escapeJs($nameId) . '").text(this.files.length ? this.files[0].name : "' . $this->escapeJs((string)__('No file chosen')) . '");});$("#' . $this->escapeJs($buttonId) . '").on("click",function(){var file=$("#' . $this->escapeJs($fileId) . '")[0].files[0];if(!file){alert("' . $this->escapeJs((string)__('Select a JSON export file first.')) . '");return;}if(!window.confirm("' . $this->escapeJs((string)__('This replaces all saved Blog settings at every scope. Continue?')) . '")){return;}var data=new FormData();data.append("settings_file",file);data.append("form_key",window.FORM_KEY);var button=$(this).prop("disabled",true);$.ajax({url:button.data("import-url"),type:"POST",data:data,processData:false,contentType:false,dataType:"json"}).done(function(response){alert(response.message);if(response.success){window.location.reload();}}).fail(function(){alert("' . $this->escapeJs((string)__('The settings import failed.')) . '");}).always(function(){button.prop("disabled",false);});});});</script>';

        return $html;
    }
}
