<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing RefreshPath.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Registry;
use SMCstylus\Blog\Controller\Adminhtml\Category;
use SMCstylus\Blog\Model\CategoryFactory;

/**
 * Class RefreshPath
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class RefreshPath extends Category
{
    /**
     * JSON Result Factory
     *
     * @var JsonFactory
     */
    public $resultJsonFactory;

    /**
     * RefreshPath constructor.
     *
     * @param JsonFactory $resultJsonFactory
     * @param CategoryFactory $categoryFactory
     * @param Registry $coreRegistry
     * @param Context $context
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context, $coreRegistry, $categoryFactory);

        $this->resultJsonFactory = $resultJsonFactory;
    }

    /**
     * Build response for refresh input element 'path' in form
     *
     * @return Json
     */
    public function execute()
    {
        $categoryId = (int)$this->getRequest()->getParam('id');

        // Answering a request that named no category is left to Magento, as it
        // always has been: the tree only ever asks about one it just moved.
        if (!$categoryId) {
            return null;
        }

        $category = $this->categoryFactory->create()->load($categoryId);

        /** @var Json $resultJson */
        return $this->resultJsonFactory->create()
            ->setData(['id' => $categoryId, 'path' => $category->getPath()]);
    }
}
