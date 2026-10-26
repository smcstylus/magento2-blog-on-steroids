<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for SelectedProducts.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Registry;
use Magento\Catalog\Helper\Image;

/**
 * Class SelectedProducts
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab
 */
class SelectedProducts extends Template
{
    /**
     * @var string
     */
    protected $_template = 'SMCstylus_Blog::post/edit/tab/selected-products.phtml';

    /**
     * @var CollectionFactory
     */
    protected $productCollectionFactory;

    /**
     * @var Registry
     */
    protected $coreRegistry;

    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * SelectedProducts constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param CollectionFactory $productCollectionFactory
     * @param Image $imageHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        CollectionFactory $productCollectionFactory,
        Image $imageHelper,
        array $data = []
    ) {
        $this->coreRegistry = $registry;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->imageHelper = $imageHelper;
        parent::__construct($context, $data);
    }

    /**
     * @return \SMCstylus\Blog\Model\Post
     */
    public function getPost()
    {
        return $this->coreRegistry->registry('smcstylus_blog_post');
    }

    /**
     * Get sorted selected products
     *
     * @return array
     */
    public function getSelectedProductsCollection()
    {
        $post = $this->getPost();
        if (!$post || !$post->getId()) {
            return [];
        }

        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect(['name', 'sku', 'small_image', 'thumbnail', 'image', 'url_key']);
        
        $collection->getSelect()->join(
            ['smcstylus_p' => $collection->getTable('smcstylus_blog_post_product')],
            'e.entity_id = smcstylus_p.entity_id',
            ['position']
        )->where('smcstylus_p.post_id = ?', $post->getId())
         ->order('smcstylus_p.position ASC');
         
        return $collection->getItems();
    }

    /**
     * @param \Magento\Catalog\Model\Product $product
     * @return string
     */
    public function getImageUrl($product)
    {
        try {
            $imageUrl = $this->imageHelper->init($product, 'product_listing_thumbnail')
                ->resize(50, 50)
                ->getUrl();
        } catch (\Exception $e) {
            $imageUrl = $this->imageHelper->getDefaultPlaceholderUrl('thumbnail');
        }

        if (!$imageUrl || strpos($imageUrl, 'placeholder') !== false) {
             // Try to use small_image directly if placeholder is returned or URL is empty
             $smallImage = $product->getSmallImage();
             if ($smallImage && $smallImage !== 'no_selection') {
                 $imageUrl = $this->_urlBuilder->getBaseUrl(['_type' => \Magento\Framework\UrlInterface::URL_TYPE_MEDIA]) 
                     . 'catalog/product' . $smallImage;
             }
        }

        return $imageUrl;
    }
}
