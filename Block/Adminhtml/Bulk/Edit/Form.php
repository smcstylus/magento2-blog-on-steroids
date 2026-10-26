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

namespace SMCstylus\Blog\Block\Adminhtml\Bulk\Edit;

use Magento\Backend\Block\Store\Switcher\Form\Renderer\Fieldset\Element;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Config\Model\Config\Source\Enabledisable;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Magento\Store\Model\System\Store;

class Form extends Generic
{
    private Enabledisable $enableDisable;
    private Store $systemStore;

    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        Enabledisable $enableDisable,
        Store $systemStore,
        array $data = []
    ) {
        $this->enableDisable = $enableDisable;
        $this->systemStore = $systemStore;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        $form = $this->_formFactory->create([
            'data' => [
                'id' => 'edit_form',
                'action' => $this->getData('action'),
                'method' => 'post',
            ],
        ]);
        $form->setUseContainer(true);
        $form->setHtmlIdPrefix('bulk_');

        $guideFieldset = $form->addFieldset('guide_fieldset', [
            'class' => 'fieldset-wide smcblog-bulk-guide-fieldset',
        ]);
        $guideFieldset->addField('bulk_guide', 'note', [
            'text' => '<div class="message message-warning smcblog-bulk-guide">'
                . '<strong>' . $this->escapeHtml(__('Maximum 100 entries per operation.')) . '</strong>'
                . '<span>' . $this->escapeHtml(__('Choose the separator, paste one name per entry, optionally convert the capitalization, then save. Empty entries are ignored and existing names in the selected Store View are skipped.')) . '</span>'
                . '</div>',
        ]);

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => __('%1 Information', ucfirst($this->getRequest()->getControllerName())),
            'class' => 'fieldset-wide',
        ]);
        $convertActions = '<div class="smcblog-bulk-convert"><strong>'
                . $this->escapeHtml(__('Convert to:')) . '</strong>'
                . '<div class="smcblog-bulk-convert__buttons">'
                . '<button type="button" class="action-secondary" data-bulk-case="original">' . $this->escapeHtml(__('Original')) . '</button>'
                . '<button type="button" class="action-secondary" data-bulk-case="upper">' . $this->escapeHtml(__('UPPERCASE')) . '</button>'
                . '<button type="button" class="action-secondary" data-bulk-case="lower">' . $this->escapeHtml(__('LOWERCASE')) . '</button>'
                . '<button type="button" class="action-secondary" data-bulk-case="title">' . $this->escapeHtml(__('Each Word Uppercase')) . '</button>'
                . '<button type="button" class="action-secondary" data-bulk-case="first">' . $this->escapeHtml(__('First Word Uppercase')) . '</button>'
                . '</div></div>'
                . '<script type="text/x-magento-init">{"#bulk_names":{"SMCstylus_Blog/js/bulk-convert":{"separator":"#bulk_separator"}}}</script>';
        $fieldset->addField('names', 'textarea', [
            'name' => 'names',
            'label' => __('Names'),
            'title' => __('Names'),
            'required' => true,
            'rows' => 10,
            'after_element_html' => $convertActions,
        ]);
        $fieldset->addField('translation_group_id', 'text', [
            'name' => 'translation_group_id',
            'label' => __('Translation Group ID'),
            'title' => __('Translation Group ID'),
            'class' => 'validate-digits',
        ]);
        $fieldset->addField('status', 'select', [
            'name' => 'status',
            'label' => __('Status'),
            'title' => __('Status'),
            'values' => $this->enableDisable->toOptionArray(),
        ]);

        if (!$this->_storeManager->isSingleStoreMode()) {
            /** @var RendererInterface $renderer */
            $renderer = $this->getLayout()->createBlock(Element::class);
            $fieldset->addField('store_ids', 'multiselect', [
                'name' => 'store_ids',
                'label' => __('Store Views'),
                'title' => __('Store Views'),
                'required' => true,
                'values' => $this->systemStore->getStoreValuesForForm(false, true),
            ])->setRenderer($renderer);
        } else {
            $fieldset->addField('store_ids', 'hidden', [
                'name' => 'store_ids',
                'value' => $this->_storeManager->getStore()->getId(),
            ]);
        }

        $fieldset->addField('separator', 'select', [
            'name' => 'separator',
            'label' => __('Separator'),
            'title' => __('Separator'),
            'values' => [
                ['value' => 'newline', 'label' => __('New line')],
                ['value' => 'comma', 'label' => __('Comma')],
            ],
        ]);

        $form->addValues(array_merge(
            ['status' => 1, 'separator' => 'comma'],
            (array)$this->getRequest()->getPostValue()
        ));
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
