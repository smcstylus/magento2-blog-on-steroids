<?php
/**
 * SMCstylus_Blog – Storefront URL of a post, for Preview.
 *
 * Same discipline as SMCstylus_AdminPreviewLink: the address is built
 * from the store's own base URL and never through the admin URL
 * builder, which would prepend the admin front name and secret key.
 * When two store views answer on the same base URL, the store is named
 * with ___store, otherwise the wrong one would render.
 *
 * A post that is not approved returns its address all the same; the
 * storefront will answer 404 until it is published, and the response
 * says so, so the admin is not left wondering.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;
use SMCstylus\Blog\Model\PostFactory;

class PreviewUrl extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /** @var JsonFactory */
    private JsonFactory $resultJsonFactory;

    /** @var PostFactory */
    private PostFactory $postFactory;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var Data */
    private Data $helper;

    /**
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param PostFactory $postFactory
     * @param StoreManagerInterface $storeManager
     * @param Data $helper
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        PostFactory $postFactory,
        StoreManagerInterface $storeManager,
        Data $helper
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->postFactory = $postFactory;
        $this->storeManager = $storeManager;
        $this->helper = $helper;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->resultJsonFactory->create();
        $post = $this->postFactory->create()->load((int)$this->getRequest()->getParam('id'));

        if (!$post->getId()) {
            return $result->setData(['success' => false, 'message' => __('Post not found.')]);
        }

        try {
            $storeId = (int)$this->getRequest()->getParam('store');
            if ($storeId <= 0) {
                $defaultStore = $this->storeManager->getDefaultStoreView();
                $storeId = $defaultStore ? (int)$defaultStore->getId() : 0;
            }
            $store = $this->storeManager->getStore($storeId);

            $baseUrl = rtrim($store->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/');
            $url = $baseUrl
                . '/' . trim($this->helper->getRoute($storeId), '/')
                . '/' . Data::TYPE_POST
                . '/' . $post->getUrlKey()
                . $this->helper->getUrlSuffix($storeId);

            if ($this->sharesBaseUrl($store)) {
                $url .= (strpos($url, '?') === false ? '?' : '&') . '___store=' . $store->getCode();
            }

            return $result->setData([
                'success' => true,
                'url' => $url,
                'visible' => (int)$post->getEnabled() === (int)AuthorStatus::APPROVED,
                'message' => (int)$post->getEnabled() === (int)AuthorStatus::APPROVED
                    ? ''
                    : (string)__('The post is not approved yet, so the storefront will answer 404 until it is published.'),
            ]);
        } catch (\Throwable $e) {
            return $result->setData(['success' => false, 'message' => __('Could not build the preview URL.')]);
        }
    }

    /**
     * Does another store view answer on the same base URL?
     *
     * @param StoreInterface $store
     * @return bool
     */
    private function sharesBaseUrl(StoreInterface $store): bool
    {
        $baseUrl = rtrim($store->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/');
        foreach ($this->storeManager->getStores() as $other) {
            if ((int)$other->getId() !== (int)$store->getId()
                && rtrim($other->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/') === $baseUrl
            ) {
                return true;
            }
        }

        return false;
    }
}
