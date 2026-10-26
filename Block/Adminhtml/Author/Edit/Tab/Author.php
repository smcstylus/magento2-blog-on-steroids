<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Author.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Author\Edit\Tab;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Cms\Model\Wysiwyg\Config;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Framework\UrlInterface;
use SMCstylus\Blog\Block\Adminhtml\Renderer\Image;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Helper\Image as ImageHelper;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;

/**
 * Class Author
 * @package SMCstylus\Blog\Block\Adminhtml\Author\Edit\Tab
 */
class Author extends Generic implements TabInterface
{
    /**
     * @var Config
     */
    public $wysiwygConfig;

    /**
     * @var ImageHelper
     */
    protected $imageHelper;

    /**
     * @var AuthorStatus
     */
    protected $authorStatus;

    /**
     * @var Data
     */
    protected $_helperData;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $customerRepository;

    /**
     * Author constructor.
     *
     * @param Config $wysiwygConfig
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param ImageHelper $imageHelper
     * @param AuthorStatus $authorStatus
     * @param Data $helperData
     * @param CustomerRepositoryInterface $customerRepository
     * @param array $data
     */
    public function __construct(
        Config $wysiwygConfig,
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        ImageHelper $imageHelper,
        AuthorStatus $authorStatus,
        Data $helperData,
        CustomerRepositoryInterface $customerRepository,
        array $data = []
    ) {
        $this->wysiwygConfig = $wysiwygConfig;
        $this->imageHelper = $imageHelper;
        $this->authorStatus = $authorStatus;
        $this->_helperData = $helperData;
        $this->customerRepository = $customerRepository;

        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareForm()
    {
        /** @var \SMCstylus\Blog\Model\Author $author */
        $author = $this->_coreRegistry->registry('smcstylus_blog_author');

        /** @var Form $form */
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('author_');
        $form->setFieldNameSuffix('author');
        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => __('Author Information'),
            'class' => 'fieldset-wide'
        ]);

        if ($author->getId()) {
            $fieldset->addField('user_id', 'hidden', ['name' => 'user_id']);
        }

        $this->addCustomerField($fieldset, (int)$author->getCustomerId());

        // id => [type, label, anything else], in the order they show
        $fields = [
            'name' => ['text', __('Display Name'), ['required' => true, 'note' => __('This name will be displayed on frontend')]],
            'status' => ['select', __('Status'), ['values' => $this->authorStatus->toArray()]],
            'type' => ['hidden', null, ['value' => 0]],
            'short_description' => ['editor', __('Short Description'), [
                'note' => __('Short Description'),
                'config' => $this->wysiwygConfig->getConfig([
                    'add_variables' => false,
                    'add_widgets' => false,
                    'add_directives' => true,
                ]),
            ]],
            'image' => [Image::class, __('Avatar'), [
                'path' => $this->imageHelper->getBaseMediaPath(ImageHelper::TEMPLATE_MEDIA_TYPE_AUTH),
            ]],
            'url_key' => ['text', __('URL Key'), []],
        ];

        foreach ($fields as $id => [$type, $label, $more]) {
            $fieldset->addField($id, $type, ['name' => $id] + ($label ? ['label' => $label, 'title' => $label] : []) + $more);
        }

        $this->addFullUrlField($fieldset, (string)$author->getUrlKey());

        foreach (['facebook_link' => 'Facebook', 'twitter_link' => 'Twitter'] as $id => $network) {
            $fieldset->addField($id, 'text', [
                'name' => $id,
                'label' => __($network),
                'title' => __($network),
                'note' => __($network . ' URL'),
                'required' => false,
                'class' => 'validate-url',
            ]);
        }

        $form->addValues($author->getData());
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * The customer the author is linked to, shown by name; or, for an author
     * linked to nobody - or to a customer since deleted - a field that opens
     * the grid of customers to pick from.
     *
     * @param \Magento\Framework\Data\Form\Element\Fieldset $fieldset
     */
    private function addCustomerField($fieldset, int $customerId): void
    {
        $customer = $this->linkedCustomer($customerId);

        if ($customer) {
            $fieldset->addField('customer_id', 'hidden', ['name' => 'customer_id', 'value' => $customerId]);
            $fieldset->addField('customer', 'label', [
                'name' => 'customer',
                'label' => __('Customer'),
                'title' => __('Customer'),
                'value' => $customer->getFirstname() . ' ' . $customer->getLastname(),
            ]);

            return;
        }

        $fieldset->addField('customer', 'text', [
            'name' => 'customer',
            'label' => __('Customer'),
            'title' => __('Customer'),
        ])->setAfterElementHtml(
            '<div id="customer-grid" style="display:none"></div>
                <script type="text/x-magento-init">
                    {
                        "#author_customer": {
                            "SMCstylus_Blog/js/view/author":{
                                "url": "' . $this->getUrl('smcstylus_blog/author/customergrid') . '"
                            }
                        }
                    }
                </script>'
        );
        $fieldset->addField('customer_id', 'hidden', ['name' => 'customer_id', 'value' => 0]);
    }

    /**
     * The author's storefront address, kept up to date as the URL key is
     * typed. The prefix used to be written here as `blog/` whatever the
     * blog's settings made it.
     *
     * @param \Magento\Framework\Data\Form\Element\Fieldset $fieldset
     */
    private function addFullUrlField($fieldset, string $urlKey): void
    {
        $store = $this->_storeManager->getDefaultStoreView();
        $prefix = $store->getBaseUrl(UrlInterface::URL_TYPE_LINK) . $this->_helperData->getRoute($store) . '/author/';
        $suffix = $this->_helperData->getUrlSuffix($store);

        $fieldset->addField('full_url', 'label', [
            'label' => __('Full URL'),
            'value' => $urlKey !== '' ? $prefix . $urlKey . $suffix : '',
        ])->setAfterElementHtml(sprintf(
            "<script>
                require(['jquery'], function ($) {
                    $('#author_url_key').on('keyup', function () {
                        $('.field-full_url .control-value').text($(this).val() === '' ? '' : %s + $(this).val() + %s);
                    });
                });
            </script>",
            json_encode($prefix, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            json_encode($suffix, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        ));
    }

    /**
     * The customer this author is linked to, if they still exist.
     */
    private function linkedCustomer(int $customerId): ?CustomerInterface
    {
        if (!$customerId) {
            return null;
        }

        try {
            return $this->customerRepository->getById($customerId);
        } catch (NoSuchEntityException $e) {
            return null;
        }
    }

    /**
     * Prepare label for tab
     *
     * @return string
     */
    public function getTabLabel()
    {
        return __('Author Info');
    }

    /**
     * Prepare title for tab
     *
     * @return string
     */
    public function getTabTitle()
    {
        return $this->getTabLabel();
    }

    /**
     * Can show tab in tabs
     *
     * @return boolean
     */
    public function canShowTab()
    {
        return true;
    }

    /**
     * Tab is hidden
     *
     * @return boolean
     */
    public function isHidden()
    {
        return false;
    }
}
