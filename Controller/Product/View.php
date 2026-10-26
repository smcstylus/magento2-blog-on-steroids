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

namespace SMCstylus\Blog\Controller\Product;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Helper\Data as HelperBlog;

/**
 * Every post about one product: the posts that have it in their Products tab.
 * The "See all" link of the Articles About This Product widget leads here.
 */
class View implements HttpGetActionInterface
{
    /** Where the page's blocks find the product. */
    public const REGISTRY_KEY = 'smcstylus_blog_product';

    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResultFactory $resultFactory,
        private readonly ProductRepositoryInterface $products,
        private readonly StoreManagerInterface $storeManager,
        private readonly Registry $registry,
        private readonly HelperBlog $helperBlog
    ) {
    }

    public function execute()
    {
        try {
            $product = $this->products->getById(
                (int)$this->request->getParam('id'),
                false,
                (int)$this->storeManager->getStore()->getId()
            );
        } catch (\Magento\Framework\Exception\NoSuchEntityException) {
            $product = null;
        }

        if (!$product || (int)$product->getStatus() !== Status::STATUS_ENABLED) {
            return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }

        $this->registry->register(self::REGISTRY_KEY, $product);
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->setPageLayout($this->helperBlog->getSidebarLayout());

        return $page;
    }
}
