<?php
/**
 * SMCstylus_Blog – Controller: Category inline edit (grid)
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use RuntimeException;
use SMCstylus\Blog\Model\Category;
use SMCstylus\Blog\Model\CategoryFactory;

class InlineEdit extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';

    /**
     * @var JsonFactory
     */
    public $jsonFactory;

    /**
     * @var CategoryFactory
     */
    public $categoryFactory;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        CategoryFactory $categoryFactory
    ) {
        $this->jsonFactory = $jsonFactory;
        $this->categoryFactory = $categoryFactory;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();
        $error = false;
        $messages = [];

        $postItems = $this->getRequest()->getParam('items', []);
        if (!($this->getRequest()->getParam('isAjax') && !empty($postItems))) {
            return $resultJson->setData([
                'messages' => [__('Please correct the data sent.')],
                'error' => true,
            ]);
        }

        $key = array_keys($postItems);
        $categoryId = !empty($key) ? (int)$key[0] : 0;
        $category = $this->categoryFactory->create()->load($categoryId);
        if (!$category->getId() || (int)$category->getLevel() === 0) {
            return $resultJson->setData([
                'messages' => [__('This Category can not be edited inline.')],
                'error' => true,
            ]);
        }
        try {
            $category->addData($postItems[$categoryId])->save();
        } catch (LocalizedException $e) {
            $messages[] = $this->getErrorWithCategoryId($category, $e->getMessage());
            $error = true;
        } catch (RuntimeException $e) {
            $messages[] = $this->getErrorWithCategoryId($category, $e->getMessage());
            $error = true;
        } catch (Exception $e) {
            $messages[] = $this->getErrorWithCategoryId($category, __('Something went wrong while saving the Category.'));
            $error = true;
        }

        return $resultJson->setData([
            'messages' => $messages,
            'error' => $error,
        ]);
    }

    /**
     * Add Category id to error message
     *
     * @param Category $category
     * @param string $errorText
     * @return string
     */
    public function getErrorWithCategoryId(Category $category, $errorText)
    {
        return '[Category ID: ' . $category->getId() . '] ' . $errorText;
    }
}
