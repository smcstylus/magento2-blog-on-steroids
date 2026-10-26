<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Edit.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Catalog\Model\Category as CategoryModel;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\BuildsAdminPage;
use SMCstylus\Blog\Controller\Adminhtml\Category;
use SMCstylus\Blog\Model\CategoryFactory;

/**
 * Class Edit
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class Edit extends Category
{
    use BuildsAdminPage;

    /**
     * Result JSON factory
     *
     * @var JsonFactory
     */
    public $resultJsonFactory;

    /**
     * @var DataObject
     */
    public $dataObject;

    /**
     * Edit constructor.
     *
     * @param DataObject $dataObject
     * @param PageFactory $resultPageFactory
     * @param JsonFactory $resultJsonFactory
     * @param CategoryFactory $categoryFactory
     * @param Registry $registry
     * @param Context $context
     */
    public function __construct(
        Context $context,
        Registry $registry,
        CategoryFactory $categoryFactory,
        DataObject $dataObject,
        PageFactory $resultPageFactory,
        JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context, $registry, $categoryFactory);

        $this->dataObject        = $dataObject;
        $this->resultPageFactory = $resultPageFactory;
        $this->resultJsonFactory = $resultJsonFactory;
    }

    /**
     * Edit Blog category page
     *
     * @return ResultInterface
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function execute()
    {
        $categoryId = (int) $this->getRequest()->getParam('id');
        $duplicate  = $this->getRequest()->getParam('duplicate');
        $category   = $this->initCategory();

        // Checked before anything is done to it: duplicating a category that
        // no longer exists used to call setId() on false.
        if (!$category) {
            return $this->resultRedirectFactory->create()->setPath('*');
        }

        if ($duplicate) {
            $category->setId(null);
            $category->setData('duplicate', true);
            $categoryId = null;
        }

        // What a failed save kept, laid back over the form. Save keeps the
        // submitted fields as they are; this looked for them under a
        // `category` key they never had, so after a failed save everything
        // typed was lost.
        $data = $this->_getSession()->getData('smcstylus_blog_category_data', true);
        if (!empty($data) && is_array($data)) {
            $category->addData($data);
        }

        $this->coreRegistry->register('category', $category);

        /** @var Page $resultPage */
        $resultPage = $this->resultPageFactory->create();

        /** Build response for ajax request */
        // Clicking a category in the tree loads its form without leaving the
        // page: the form, the breadcrumbs above it and the toolbar come back
        // as json. A branch here rebuilt breadcrumbs from a "deleted path" kept
        // in the session; nothing has ever put one there.
        if ($this->getRequest()->getQuery('isAjax')) {
            $layout = $resultPage->getLayout();
            $answer = $this->dataObject->addData([
                'content' => $layout->getBlock('smcstylus.blog.category.edit')->getFormHtml()
                    . $layout->getBlock('smcstylus.blog.category.tree')
                        ->getBreadcrumbsJavascript((string)$category->getPath(), 'editingCategoryBreadcrumbs'),
                'messages' => $layout->getMessagesBlock()->getGroupedHtml(),
                'toolbar' => $layout->getBlock('page.actions.toolbar')->toHtml(),
            ]);

            $this->_eventManager->dispatch(
                'smcstylus_blog_category_prepare_ajax_response',
                ['response' => $answer, 'controller' => $this]
            );

            return $this->resultJsonFactory->create()
                ->setHeader('Content-type', 'application/json', true)
                ->setData($answer->getData());
        }

        $resultPage->setActiveMenu('SMCstylus_Blog::category');
        $resultPage->getConfig()->getTitle()->prepend(__('Categories'));

        if ($categoryId) {
            $title = __('%1 (ID: %2)', $category->getName(), $categoryId);
        } else {
            $parentId = (int) $this->getRequest()->getParam('parent');
            if ($parentId && $parentId != CategoryModel::TREE_ROOT_ID) {
                $title = __('SMCstylus Blog on Steroids | New Child Category');
            } else {
                $title = __('SMCstylus Blog on Steroids | New Root Category');
            }
        }
        $resultPage->getConfig()->getTitle()->prepend($title);

        $resultPage->addBreadcrumb(__('Manage Categories'), __('Manage Categories'));

        return $resultPage;
    }
}
