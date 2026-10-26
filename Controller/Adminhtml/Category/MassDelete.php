<?php
/**
 * SMCstylus_Blog – Controller: Category mass delete (grid)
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
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

/**
 * Class MassDelete
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class MassDelete extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';

    /**
     * MassDelete constructor.
     *
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory
    ) {
        parent::__construct($context, $filter, $collectionFactory);
    }

    /**
     * Deletes the selected categories.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $categories = $this->selectedRecords();
        // never delete ROOT, even via select-all
        $categories->addFieldToFilter('category_id', ['gt' => 1]);

        try {
            $categories->walk('delete');

            $this->messageManager->addSuccessMessage(__('Categories have been deleted.'));
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(
                __('Something went wrong while deleting Categories: %1', $e->getMessage())
            );
        }

        return $this->backToGrid();
    }
}
