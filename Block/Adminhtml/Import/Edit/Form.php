<?php
/**
 * SMCstylus_Blog – Block: where to import a blog from.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Import\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use SMCstylus\Blog\Model\Config\Source\Import\Behaviour;
use SMCstylus\Blog\Model\Config\Source\Import\Type;

/**
 * A select for the source, then one hidden fieldset per source with the same
 * connection fields; the page script shows the one chosen.
 */
class Form extends Generic
{
    /**
     * @var Type
     */
    private $importType;

    /**
     * @var Behaviour
     */
    private $importBehaviour;

    /**
     * @var Yesno
     */
    private $yesNo;

    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        Type $importType,
        Behaviour $importBehaviour,
        Yesno $yesNo,
        array $data = []
    ) {
        $this->importType = $importType;
        $this->importBehaviour = $importBehaviour;
        $this->yesNo = $yesNo;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        $form = $this->_formFactory->create(['data' => [
            'id' => 'edit_form',
            'action' => '',
            'method' => 'post',
            'enctype' => 'multipart/form-data',
        ]]);
        $form->setFieldNameSuffix('import');

        $sources = $this->importType->toOptionArray();
        $form->addFieldset('base_fieldset', ['legend' => __('Import Settings')])->addField('import_type', 'select', [
            'name' => 'import_type',
            'label' => __('Import Type'),
            'title' => __('Import Type'),
            'values' => $sources,
            'required' => true,
            'onchange' => 'smcstylusBlogImport.initImportFieldsSet()',
        ]);

        foreach ($sources as $source) {
            if ((string)$source['value'] !== '') {
                $this->addSourceFieldset($form, (string)$source['value'], (string)$source['label']);
            }
        }

        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * @param \Magento\Framework\Data\Form $form
     */
    private function addSourceFieldset($form, string $source, string $label): void
    {
        $fieldset = $form->addFieldset($source . '_fieldset', [
            'legend' => $label . __(' Import'),
            'class' => 'no-display',
        ]);
        $fieldset->addField($source . '_import_name', 'hidden', ['name' => 'import_name', 'value' => $label]);

        // name => [type, label, note, anything else]
        $connection = [
            'db_name' => ['text', 'Database Name', 'Your SQL database name', ['required' => true]],
            'user_name' => ['text', 'Database User Name', 'Your SQL database User name', ['required' => true]],
            // A password field, not a text one: it held the other blog's
            // database password in plain sight, and browsers offered to keep it.
            'db_password' => ['password', 'Database Password', 'Your SQL database Password', ['autocomplete' => 'new-password']],
            'db_host' => ['text', 'Database Host', 'Your SQL database Hostname', ['required' => true, 'value' => 'localhost']],
            'table_prefix' => ['text', 'Table Prefix', 'Your table prefix name', []],
        ];

        foreach ($connection as $name => [$type, $title, $note, $more]) {
            $fieldset->addField($source . '_' . $name, $type, [
                'name' => $name,
                'title' => __($title),
                'label' => __($title),
                'class' => $source,
                'note' => __($note),
            ] + $more);
        }

        $fieldset->addField($source . '_import_behaviour', 'select', [
            'name' => 'import_behaviour',
            'label' => __('Import Behaviour'),
            'title' => __('Import Behaviour'),
            'values' => $this->importBehaviour->toOptionArray(),
            'note' => __('This action is applied to all data'),
            'onchange' => 'smcstylusBlogImport.initExpandBehaviour();',
        ]);
        $fieldset->addField($source . '_import_behaviour_expand', 'select', [
            'name' => 'import_behaviour_expand',
            'label' => __('Allow update content on existing URL-key'),
            'title' => __('Allow update content on existing URL-key'),
            'values' => $this->yesNo->toOptionArray(),
            'note' => __('If <b>Yes</b>, content will be updated on posts with existing url-key. Select <b>No</b> to add a new post'),
            'value' => 1,
        ]);
        $fieldset->addField($source . '_import_image_path', 'note', [
            'name' => 'import_image_path',
            'label' => __('Image Path Hint'),
            'title' => __('Image Path Hint'),
            'text' => '<div class="image-path"></div>',
        ]);

        if ($source === Type::MAGEPLAZA) {
            $fieldset->addField($source . '_autodetect', 'note', [
                'name' => 'autodetect',
                'label' => __('Autodetect'),
                'title' => __('Autodetect'),
                'text' => '<button type="button" id="btn_mageplaza_autodetect" class="action-default scalable"'
                    . ' onclick="smcstylusBlogImport.autodetectMageplaza()">'
                    . '<span>' . __('Autodetect Mageplaza Data') . '</span>'
                    . '</button>'
                    . '<div id="mageplaza_autodetect_result" style="margin-top:8px;"></div>',
                'note' => __('Click to check if Mageplaza Better Blog data exists in the current database and auto-fill the connection fields below.'),
            ]);
        }
    }
}
