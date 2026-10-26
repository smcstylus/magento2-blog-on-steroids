<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Product.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab;

use Exception;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Column;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Helper\Data;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use SMCstylus\Blog\Model\Tag;

/**
 * Class Product
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab
 */
class Product extends Extended implements TabInterface
{
    /**
     * @var CollectionFactory
     */
    public $productCollectionFactory;

    /**
     * @var Registry
     */
    public $coreRegistry;

    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var \Magento\Catalog\Helper\Image
     */
    protected $imageHelper;

    /**
     * Product constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param \Magento\Backend\Helper\Data $backendHelper
     * @param \Magento\Framework\App\RequestInterface $request
     * @param CollectionFactory $productCollectionFactory
     * @param \Magento\Catalog\Helper\Image $imageHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        \Magento\Backend\Helper\Data $backendHelper,
        \Magento\Framework\App\RequestInterface $request,
        CollectionFactory $productCollectionFactory,
        \Magento\Catalog\Helper\Image $imageHelper,
        array $data = []
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->coreRegistry             = $registry;
        $this->request                  = $request;
        $this->imageHelper              = $imageHelper;

        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * Set grid params
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('post_tabs_product_section');
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('ASC');
        $this->setSaveParametersInSession(true);
        $this->setUseAjax(true);
        // Removed default filter to allow users to see all products in the left grid of the split panel
        // Removed direct template to ensure native grid logic works, will wrap in _toHtml
    }

    /**
     * @inheritdoc
     */
    protected function _prepareCollection()
    {
        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect(['name', 'sku', 'small_image', 'thumbnail']);
        // Removed clear() which was resetting attributes

        $collection->getSelect()->joinLeft(
            ['smcstylus_p' => $collection->getTable('smcstylus_blog_post_product')],
            'e.entity_id = smcstylus_p.entity_id',
            ['position']
        )->group('e.entity_id');

        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * @return $this
     * @throws Exception
     */
    protected function _prepareColumns()
    {
        $this->addColumn('in_products', [
            'header_css_class' => 'a-center',
            'type'             => 'checkbox',
            'name'             => 'in_product',
            'values'           => $this->_getSelectedProducts(),
            'align'            => 'center',
            'index'            => 'entity_id'
        ]);
        $this->addColumn('entity_id', [
            'header'           => __('ID'),
            'sortable'         => true,
            'index'            => 'entity_id',
            'type'             => 'number',
            'header_css_class' => 'col-id',
            'column_css_class' => 'col-id'
        ]);
        $this->addColumn('thumbnail', [
            'header'   => __('Thumbnail'),
            'index'    => 'small_image',
            'renderer' => \SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\ProductImage::class,
            'filter'   => false,
            'sortable' => false,
            'header_css_class' => 'col-thumbnail',
            'column_css_class' => 'col-thumbnail'
        ]);
        $this->addColumn('name', [
            'header' => __('Name'),
            'index'  => 'name',
        ]);
        $this->addColumn('sku', [
            'header'           => __('Sku'),
            'index'            => 'sku',
            'header_css_class' => 'col-name',
            'column_css_class' => 'col-name'
        ]);

        if ($this->request->getParam('post_id') || $this->getPost()->getId()) {
            $this->addColumn('position', [
                'header' => __('Position'),
                'name' => 'position',
                'width' => 60,
                'type' => 'number',
                'validate_class' => 'validate-number',
                'index' => 'position',
                'editable' => true,
                'edit_only' => true,
            ]);
        } else {
            $this->addColumn('position', [
                'header' => __('Position'),
                'name' => 'position',
                'width' => 60,
                'type' => 'number',
                'validate_class' => 'validate-number',
                'index' => 'position',
                'editable' => true,
                'filter' => false,
                'edit_only' => true,
            ]);
        }

        return $this;
    }

    /**
     * Retrieve selected Tags
     *
     * @return array
     */
    protected function _getSelectedProducts()
    {
        $submitted = $this->getRequest()->getPost('post_products', null);

        if (is_array($submitted)) {
            return $submitted;
        }

        return array_keys((array)$this->getPost()->getProductsPosition());
    }

    /**
     * Retrieve selected Tags
     *
     * @return array
     */
    public function getSelectedProducts()
    {
        $selected = $this->getPost()->getProductsPosition();

        if (!is_array($selected)) {
            return [];
        }

        foreach ($selected as $productId => $position) {
            $selected[$productId] = ['position' => $position];
        }

        return $selected;
    }

    /**
     * @param Tag|Object $item
     *
     * @return string
     */
    public function getRowUrl($item)
    {
        return '#';
    }

    /**
     * get grid url
     *
     * @return string
     */
    public function getGridUrl()
    {
        $postId = $this->getPost()->getId();

        return $this->getUrl('*/*/productsGrid', ['post_id' => $postId]);
    }

    /**
     * @return \SMCstylus\Blog\Model\Post
     */
    public function getPost()
    {
        return $this->coreRegistry->registry('smcstylus_blog_post');
    }

    /**
     * @param Column $column
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function _addColumnFilterToCollection($column)
    {
        if ($column->getId() !== 'in_products') {
            parent::_addColumnFilterToCollection($column);

            return $this;
        }

        $productIds = $this->_getSelectedProducts();
        if (empty($productIds)) {
            $productIds = 0;
        }

        if ($column->getFilter()->getValue()) {
            $this->getCollection()->addFieldToFilter('entity_id', ['in' => $productIds]);
        } elseif ($productIds) {
            $this->getCollection()->addFieldToFilter('entity_id', ['nin' => $productIds]);
        }

        return $this;
    }

    /**
     * @return string
     */
    public function getTabLabel()
    {
        return __('Products');
    }

    /**
     * @return bool
     */
    public function isHidden()
    {
        return false;
    }

    /**
     * @return string
     */
    public function getTabTitle()
    {
        return $this->getTabLabel();
    }

    /**
     * @return bool
     */
    public function canShowTab()
    {
        return true;
    }

    /**
     * @return string
     */
    public function getTabUrl()
    {
        return $this->getUrl('smcstylus_blog/post/products', ['_current' => true]);
    }

    /**
     * @return string
     */
    public function getTabClass()
    {
        return 'ajax only';
    }

    /**
     * Get sorted selected products
     *
     * @return array
     */
    public function getSelectedProductsCollection()
    {
        /** @var Collection $collection */
        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect(['name', 'sku', 'small_image']);
        
        if ($this->getPost()->getId()) {
            $collection->getSelect()->join(
                ['smcstylus_p' => $collection->getTable('smcstylus_blog_post_product')],
                'e.entity_id = smcstylus_p.entity_id',
                ['position']
            )->where('smcstylus_p.post_id = ?', $this->getPost()->getId())
             ->order('smcstylus_p.position ASC');
             
            return $collection->getItems();
        }
        
        return [];
    }

    /**
     * @param \Magento\Catalog\Model\Product $product
     * @return string
     */
    public function getImageUrl($product)
    {
        return $this->imageHelper->init($product, 'product_listing_thumbnail')
            ->resize(50, 50)
            ->getUrl();
    }

}
