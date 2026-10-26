<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for RelatedProduct.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Post;

use Exception;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Block\Product\ListProduct;
use Magento\Catalog\Helper\Output;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ProductRepository;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\ConfigurableProduct\Model\ResourceModel\Product\Type\Configurable;
use Magento\Framework\Data\Helper\PostHelper;
use Magento\Framework\Url\Helper\Data;
use SMCstylus\Blog\Helper\Data as HelperData;

/**
 * Class RelatedProduct
 * @package SMCstylus\Blog\Block\Post
 */
class RelatedProduct extends ListProduct
{
    /**
     * Default related product page title
     */
    const TITLE = 'Related Products';

    /**
     * Default limit related products
     */
    const LIMIT = '12';

    /**
     * @var CollectionFactory
     */
    protected $_productCollectionFactory;

    /**
     * @var HelperData
     */
    protected $helper;

    /**
     * @var Output
     */
    protected $outputHelper;

    /**
     * @var Configurable
     */
    protected $catalogProductTypeConfigurable;

    /**
     * @var ProductRepository
     */
    protected $productRepository;

    /**
     * RelatedProduct constructor.
     *
     * @param Context $context
     * @param PostHelper $postDataHelper
     * @param Resolver $layerResolver
     * @param CategoryRepositoryInterface $categoryRepository
     * @param CollectionFactory $productCollectionFactory
     * @param Configurable $catalogProductTypeConfigurable
     * @param ProductRepository $productRepository
     * @param HelperData $helperData
     * @param Output $output
     * @param Data $urlHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        PostHelper $postDataHelper,
        Resolver $layerResolver,
        CategoryRepositoryInterface $categoryRepository,
        CollectionFactory $productCollectionFactory,
        Configurable $catalogProductTypeConfigurable,
        ProductRepository $productRepository,
        HelperData $helperData,
        Output $output,
        Data $urlHelper,
        array $data = []
    ) {
        $this->_productCollectionFactory      = $productCollectionFactory;
        $this->helper                         = $helperData;
        $this->outputHelper                   = $output;
        $this->catalogProductTypeConfigurable = $catalogProductTypeConfigurable;
        $this->productRepository              = $productRepository;

        parent::__construct($context, $postDataHelper, $layerResolver, $categoryRepository, $urlHelper, $data);
    }

    /**
     * @return Output
     */
    public function getHelper()
    {
        return $this->outputHelper;
    }

    /**
     * @return mixed
     */
    public function relatedMode()
    {
        return $this->helper->getProductPostConfig('related_mode');
    }

    /**
     * @return mixed
     */
    public function hasProduct()
    {
        $collection = $this->_getProductCollection();

        return $collection->getSize();
    }

    /**
     * Get ProductCollection in same brand (filter by Attribute Option_Id)
     *
     * @return mixed
     */
    public function _getProductCollection()
    {
        if ($this->_productCollection === null) {
            $postId     = $this->getRequest()->getParam('id');
            $storeId    = $this->_storeManager->getStore()->getId();

            $collection = $this->_productCollectionFactory->create()
                ->addAttributeToSelect(['name', 'small_image', 'image', 'thumbnail', 'price', 'url_key', 'url_path', 'status', 'visibility', 'pret_m_2', 'pret_special_m2'])
                ->setStoreId($storeId)
                ->addStoreFilter($storeId);

            $collection->addUrlRewrite();

            $collection->getSelect()
                ->join(
                    ['product_post' => $collection->getTable('smcstylus_blog_post_product')],
                    'e.entity_id = product_post.entity_id',
                    ['position']
                )
                ->where('product_post.post_id = ?', (int)$postId)
                ->order('product_post.position ASC')
                ->limit((int) $this->helper->getProductPostConfig('product_limit') ?: self::LIMIT);

            $this->_productCollection = $collection;
        }

        return $this->_productCollection;
    }

    /**
     * @inheritdoc
     */
    public function getMode()
    {
        return 'grid';
    }

    /**
     * @inheritdoc
     */
    public function getToolbarHtml()
    {
        return null;
    }

    /**
     * @inheritdoc
     */
    public function getAdditionalHtml()
    {
        return null;
    }

    /**
     * @inheritdoc
     */
    protected function _beforeToHtml()
    {
        return $this;
    }

    /**
     * @param Product $product
     *
     * @return mixed
     */
    public function getParentProductUrl($product)
    {
        $storeId = $this->_storeManager->getStore()->getId();
        $product->setStoreId($storeId);

        // Try product's own URL first (uses URL rewrites from collection)
        $directUrl = $product->getProductUrl();
        if ($directUrl && strpos($directUrl, '/catalog/product/view/id/') === false) {
            return $directUrl;
        }

        // Fallback: try configurable parent if direct URL is non-rewritten
        $parentByChild = $this->catalogProductTypeConfigurable->getParentIdsByChild($product->getId());
        if (isset($parentByChild[0])) {
            try {
                $parentProduct = $this->productRepository->getById($parentByChild[0], false, $storeId, true);
                $parentProduct->setStoreId($storeId);
                $parentUrl = $parentProduct->getProductUrl();
                if ($parentUrl && strpos($parentUrl, '/catalog/product/view/id/') === false) {
                    return $parentUrl;
                }
            } catch (Exception $e) {
                // fall through
            }
        }

        return $directUrl;
    }
}
