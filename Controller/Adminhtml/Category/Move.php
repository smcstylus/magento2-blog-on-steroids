<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Move.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Messages;
use Magento\Framework\View\LayoutFactory;
use SMCstylus\Blog\Controller\Adminhtml\Category;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\MainCore\Logger\LoggerManager;

/**
 * Class Move
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class Move extends Category
{
    /**
     * JSON Result Factory
     *
     * @var JsonFactory
     */
    public $resultJsonFactory;

    /**
     * Layout Factory
     *
     * @var LayoutFactory
     */
    public $layoutFactory;

    /**
     * @var LoggerManager
     */
    private LoggerManager $loggerManager;

    /**
     * Move constructor.
     *
     * @param JsonFactory $resultJsonFactory
     * @param LayoutFactory $layoutFactory
     * @param LoggerManager $loggerManager
     * @param CategoryFactory $categoryFactory
     * @param Registry $coreRegistry
     * @param Context $context
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        JsonFactory $resultJsonFactory,
        LayoutFactory $layoutFactory,
        LoggerManager $loggerManager
    ) {
        parent::__construct($context, $coreRegistry, $categoryFactory);

        $this->resultJsonFactory = $resultJsonFactory;
        $this->layoutFactory = $layoutFactory;
        $this->loggerManager = $loggerManager;
    }

    /**
     * @return Json
     */
    public function execute()
    {
        /** New parent Blog category identifier */
        $parentNodeId = $this->getRequest()->getPost('pid', false);

        /** Blog category id after which we have put our Blog category */
        $prevNodeId = $this->getRequest()->getPost('aid', false);

        /** @var $block Messages */
        $block = $this->layoutFactory->create()->getMessagesBlock();
        $error = false;

        try {
            $category = $this->initCategory();
            if ($category === false) {
                // Reported the same way as a refused move; the loader has
                // already said why the category could not be read.
                throw new LocalizedException(__('There was a Blog category move error.'));
            }

            $category->move($parentNodeId, $prevNodeId);
        } catch (LocalizedException $e) {
            // The reason, not a generic line: "cannot be moved under one of its
            // own subcategories" tells the administrator what to do instead.
            $error = true;
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (Exception $e) {
            $error = true;
            $this->messageManager->addErrorMessage(__('There was a Blog category move error.'));
            $this->loggerManager->getForModule('SMCstylus_Blog')->critical($e->getMessage(), ['exception' => $e]);
        }

        if (!$error) {
            $this->messageManager->addSuccessMessage(__('You moved the Blog category'));
        }

        $block->setMessages($this->messageManager->getMessages(true));

        return $this->resultJsonFactory->create()->setData([
            'messages' => $block->getGroupedHtml(),
            'error' => $error
        ]);
    }
}
