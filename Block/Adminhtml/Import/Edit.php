<?php
/**
 * SMCstylus_Blog – Block: the frame around the import form.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Import;

use Magento\Backend\Block\Widget\Form\Container;

/**
 * The import form has one action, checking the connection; the import itself
 * starts from there.
 */
class Edit extends Container
{
    protected function _construct()
    {
        parent::_construct();

        foreach (['back', 'reset', 'save'] as $button) {
            $this->buttonList->remove($button);
        }

        $this->buttonList->add('check-connection', [
            'label' => __('Check Connection'),
            'class' => 'primary',
            'data_attribute' => ['mage-init' => ['button' => ['target' => '#edit_form']]],
            'onclick' => 'smcstylusBlogImport.initImportCheckConnection();',
        ], -100);

        $this->_objectId = 'import_id';
        $this->_blockGroup = 'SMCstylus_Blog';
        $this->_controller = 'adminhtml_import';
    }

    public function getHeaderText()
    {
        return __('Import Setting');
    }
}
