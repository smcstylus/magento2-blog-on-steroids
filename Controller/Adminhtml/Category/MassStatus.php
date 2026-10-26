<?php
/**
 * SMCstylus_Blog – Controller: Category mass status (grid)
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

/**
 * Class MassStatus
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class MassStatus extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';

    /**
     * MassStatus constructor.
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
     * Enables or disables the selected categories.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $categories = $this->selectedRecords();
        // ROOT stays enabled, even via select-all
        $categories->addFieldToFilter('category_id', ['gt' => 1]);
        $status = (int)$this->getRequest()->getParam('status');

        $updated = $this->updateEach($categories, static function ($category) use ($status) {
            $category->setEnabled($status)->save();
        });

        if ($updated) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 record(s) have been updated.', $updated)
            );
        }

        return $this->backToGrid();
    }
}
