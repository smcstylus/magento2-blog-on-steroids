<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

namespace SMCstylus\Blog\Block\Adminhtml\Author;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory as CustomerCollectionFactory;
use Magento\Customer\Model\ResourceModel\Group\CollectionFactory as GroupCollectionFactory;

/**
 * Opens under the author form's Customer field: every customer not yet linked
 * to an author, one to pick with a radio button.
 */
class CustomerGrid extends Extended
{
    /**
     * @var CustomerCollectionFactory
     */
    private $customers;

    /**
     * @var GroupCollectionFactory
     */
    private $groups;

    public function __construct(
        Context $context,
        Data $backendHelper,
        CustomerCollectionFactory $customerFactory,
        GroupCollectionFactory $customerGroup,
        array $data = []
    ) {
        $this->customers = $customerFactory;
        $this->groups = $customerGroup;
        parent::__construct($context, $backendHelper, $data);
    }

    protected function _construct()
    {
        parent::_construct();
        $this->setId('customer-grid');
        $this->setDefaultSort('entity_id');
        $this->setUseAjax(true);
    }

    protected function _prepareCollection()
    {
        $customers = $this->customers->create();
        $customers->getSelect()
            ->joinLeft(
                ['author' => $customers->getTable('smcstylus_blog_author')],
                'e.entity_id = author.customer_id',
                ['author.user_id AS user_id']
            )
            ->where('author.user_id IS NULL');
        $this->setCollection($customers);

        return parent::_prepareCollection();
    }

    protected function _prepareColumns()
    {
        $columns = [
            'customer_id' => [
                'header_css_class' => 'a-center',
                'type' => 'radio',
                'html_name' => 'customer_id',
                'align' => 'center',
                'index' => 'entity_id',
                'filter' => false,
                'sortable' => false,
            ],
            'entity_id' => ['header' => __('ID'), 'sortable' => true, 'index' => 'entity_id'],
            'firstname' => ['header' => __('First Name'), 'index' => 'firstname', 'type' => 'text', 'sortable' => true],
            'lastname' => ['header' => __('Last Name'), 'index' => 'lastname', 'type' => 'text', 'sortable' => true],
            'email' => ['header' => __('Email'), 'index' => 'email', 'type' => 'text', 'sortable' => true],
            'group_id' => [
                'header' => __('Group'),
                'index' => 'group_id',
                'type' => 'options',
                'options' => $this->groups->create()->toOptionHash(),
                'sortable' => true,
            ],
        ];

        foreach ($columns as $id => $column) {
            $this->addColumn($id, $column);
        }

        return parent::_prepareColumns();
    }

    public function getGridUrl()
    {
        return $this->getUrl('smcstylus_blog/author/customergrid', ['_current' => true]);
    }
}
