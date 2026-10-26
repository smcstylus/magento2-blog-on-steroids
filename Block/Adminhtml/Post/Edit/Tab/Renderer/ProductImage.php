<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for ProductImage.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer;

use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Catalog\Helper\Image;
use Magento\Framework\DataObject;

/**
 * Class ProductImage
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer
 */
class ProductImage extends AbstractRenderer
{
    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * @var \Magento\Framework\Escaper
     */
    protected $escaper;

    /**
     * ProductImage constructor.
     *
     * @param \Magento\Backend\Block\Context $context
     * @param Image $imageHelper
     * @param \Magento\Framework\Escaper $escaper
     * @param array $data
     */
    public function __construct(
        \Magento\Backend\Block\Context $context,
        Image $imageHelper,
        \Magento\Framework\Escaper $escaper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->imageHelper = $imageHelper;
        $this->escaper = $escaper;
    }

    /**
     * @param DataObject $row
     * @return string
     */
    public function render(DataObject $row)
    {
        try {
            $imageCode = 'product_listing_thumbnail';
            $imageUrl = $this->imageHelper->init($row, $imageCode)
                ->resize(50, 50)
                ->getUrl();
        } catch (\Exception $e) {
            $imageUrl = $this->imageHelper->getDefaultPlaceholderUrl('thumbnail');
        }

        if (!$imageUrl || strpos($imageUrl, 'placeholder') !== false) {
             // Try to use small_image directly if placeholder is returned or URL is empty
             $smallImage = $row->getSmallImage();
             if ($smallImage && $smallImage !== 'no_selection') {
                 $imageUrl = $this->_urlBuilder->getBaseUrl(['_type' => \Magento\Framework\UrlInterface::URL_TYPE_MEDIA]) 
                     . 'catalog/product' . $smallImage;
             }
        }

        return '<img src="' . $imageUrl . '" width="50" height="50" style="object-fit: contain; border: 1px solid #d6d6d6;" alt="' . $this->escaper->escapeHtmlAttr($row->getName()) . '" />';
    }
}
