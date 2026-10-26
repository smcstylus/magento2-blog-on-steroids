<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Save.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Helper\Js;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Registry;
use Magento\Framework\View\LayoutFactory;
use SMCstylus\Blog\Controller\Adminhtml\Category;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Helper\Data;

/**
 * Class Save
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class Save extends Category
{
    use \SMCstylus\Blog\Controller\Adminhtml\SavesFromAdmin;

    /**
     * Result Raw Factory
     *
     * @var RawFactory
     */
    public $resultRawFactory;

    /**
     * Result Json Factory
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
     * JS helper
     *
     * @var Js
     */
    public $jsHelper;

    /**
     * @var Data
     */
    public $_helperData;

    /**
     * Save constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param CategoryFactory $categoryFactory
     * @param RawFactory $resultRawFactory
     * @param JsonFactory $resultJsonFactory
     * @param LayoutFactory $layoutFactory
     * @param Js $jsHelper
     * @param Data $helperData
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        RawFactory $resultRawFactory,
        JsonFactory $resultJsonFactory,
        LayoutFactory $layoutFactory,
        Js $jsHelper,
        Data $helperData
    ) {
        parent::__construct($context, $coreRegistry, $categoryFactory);

        $this->resultRawFactory  = $resultRawFactory;
        $this->resultJsonFactory = $resultJsonFactory;
        $this->layoutFactory     = $layoutFactory;
        $this->jsHelper          = $jsHelper;
        $this->_helperData       = $helperData;
    }

    /**
     * @return Json|Redirect
     */
    public function execute()
    {
        if ($this->getRequest()->getPost('return_session_messages_only')) {
            $data = $this->modalData();
            $this->_helperData->handleSeoValueBeforeSave($data);
            $category = $this->initCategory()->addData($data);
            $parent = $this->placeUnder($category, $data['parent'] ?? $this->getRequest()->getParam('parent'));

            return $this->saveFromModal(
                $category,
                __('You saved the category.'),
                __('Something went wrong while saving the category.'),
                ['parent' => $parent]
            );
        }

        $data = $this->getRequest()->getPost('category');

        if (!$data) {
            return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/*/edit', ['_current' => true]);
        }

        if ($this->getRequest()->getParam('duplicate')) {
            unset($data['id']);
        }

        // Where a category sits is the tree's to say - Move, and placeUnder()
        // for a new one. The form carries the path as it was when the form
        // opened, so a category moved in the tree and then saved from its
        // still-open form took its old path back while keeping its new
        // parent and level.
        unset($data['path'], $data['parent_id'], $data['level'], $data['children_count'], $data['position']);

        $category = $this->initCategory(false, true);

        if (!$category) {
            return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/*/', ['_current' => true]);
        }

        $this->_helperData->handleSeoValueBeforeSave($data);
        $category->addData($data);

        if ($posts = $this->getRequest()->getPost('selected_products')) {
            $category->setPostsData(json_decode($posts, true));
        }

        if (!$category->getId()) {
            $this->placeUnder($category, $this->getRequest()->getParam('parent'));
        }

        return $this->saveFromForm(
            $category,
            $data,
            'category',
            __('You saved the Blog Category.'),
            __('Something went wrong while saving the Blog Category.')
        );
    }

    /**
     * Puts a new category under its parent, or under the root when the parent
     * named is missing or does not exist. A parent that did not exist used to
     * give the category an empty path, outside the tree.
     */
    private function placeUnder(\SMCstylus\Blog\Model\Category $category, $parentId): int
    {
        $parent = $this->categoryFactory->create()->load((int)$parentId);

        if (!$parent->getId()) {
            $parent = $this->categoryFactory->create()->load(\SMCstylus\Blog\Model\Category::ROOT_CATEGORY_ID);
        }

        $category->setPath($parent->getPath())->setParentId((int)$parent->getId());

        return (int)$parent->getId();
    }
}
