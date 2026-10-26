<?php
/**
 * SMCstylus_Blog – Controller: a category's children for the admin tree.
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
use Magento\Framework\View\LayoutFactory;
use SMCstylus\Blog\Block\Adminhtml\Category\Tree;
use SMCstylus\Blog\Controller\Adminhtml\Category;
use SMCstylus\Blog\Model\CategoryFactory;

/**
 * Answers the tree when a node is expanded: that category's children, as json.
 */
class CategoriesJson extends Category
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var LayoutFactory
     */
    private $layoutFactory;

    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory,
        JsonFactory $resultJsonFactory,
        LayoutFactory $layoutFactory
    ) {
        parent::__construct($context, $coreRegistry, $categoryFactory);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->layoutFactory = $layoutFactory;
    }

    /**
     * A node deleted in another tab since the tree was drawn has no children
     * to show. It used to answer with a redirect to the category page, which
     * the tree then failed to read as json, and left "This category no longer
     * exists." waiting in the session for whatever page came next.
     *
     * @return Json
     */
    public function execute()
    {
        $id = (int)$this->getRequest()->getPost('id');
        $category = $this->categoryFactory->create();

        if ($id) {
            $category->load($id);
        }

        if (!$category->getId()) {
            return $this->resultJsonFactory->create()->setJsonData('[]');
        }

        $this->coreRegistry->register('category', $category);

        return $this->resultJsonFactory->create()->setJsonData(
            $this->layoutFactory->create()->createBlock(Tree::class)->getTreeJson($category)
        );
    }
}
