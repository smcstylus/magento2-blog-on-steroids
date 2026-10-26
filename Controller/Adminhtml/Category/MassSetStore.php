<?php
/**
 * SMCstylus_Blog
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
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

/**
 * Class MassSetStore
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class MassSetStore extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';

    /**
     * MassSetStore constructor.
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
     * Assigns categories to the chosen store views, either the grid selection
     * or every category when the form asked for all of them.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $categories = $this->targetCategories();
        $storeIds = $this->getRequest()->getParam('store_ids', '0');

        if (is_array($storeIds)) {
            $storeIds = implode(',', $storeIds);
        }

        $updated = $this->updateEach($categories, static function ($category) use ($storeIds) {
            $category->setData('store_ids', $storeIds)->save();
        });

        if ($updated) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 category(ies) have been updated.', $updated)
            );
        }

        if ($this->getRequest()->isXmlHttpRequest()) {
            return $this->resultFactory->create(ResultFactory::TYPE_JSON)
                ->setData(['success' => true, 'updated' => $updated]);
        }

        return $this->backToGrid();
    }

    /**
     * The grid selection, or every category bar ROOT when "apply to all" was
     * requested.
     *
     * @return AbstractDb
     * @throws LocalizedException
     */
    private function targetCategories(): AbstractDb
    {
        if (!$this->getRequest()->getParam('apply_all')) {
            return $this->selectedRecords();
        }

        $categories = $this->collectionFactory->create();
        // Exclude ROOT category
        $categories->addFieldToFilter('category_id', ['gt' => 1]);

        return $categories;
    }
}
