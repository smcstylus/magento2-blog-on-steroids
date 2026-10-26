<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Delete.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use SMCstylus\Blog\Controller\Adminhtml\Category;

/**
 * Class Delete
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class Delete extends Category
{
    use \SMCstylus\Blog\Controller\Adminhtml\DeletesRecord;

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        $category = $this->categoryFactory->create()->load((int)$this->getRequest()->getParam('id'));

        // The root holds the whole tree. The resource takes a category's
        // branch with it, so deleting the root would take every category.
        return $this->deleteRecord(
            $category,
            __('The Blog Category has been deleted.'),
            __('Blog Category to delete was not found.'),
            (int)$category->getId() === \SMCstylus\Blog\Model\Category::ROOT_CATEGORY_ID
                ? __('The root category cannot be deleted.')
                : null
        );
    }
}
