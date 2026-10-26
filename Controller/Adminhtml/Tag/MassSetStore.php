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

namespace SMCstylus\Blog\Controller\Adminhtml\Tag;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Tag\CollectionFactory;

/**
 * Class MassSetStore
 * @package SMCstylus\Blog\Controller\Adminhtml\Tag
 */
class MassSetStore extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::tag';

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
     * Assigns the selected tags to the chosen store views.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $tags = $this->selectedRecords();
        $storeIds = $this->getRequest()->getParam('store_ids', '0');

        // Normalize: array -> comma-separated string
        if (is_array($storeIds)) {
            $storeIds = implode(',', $storeIds);
        }

        $updated = $this->updateEach($tags, static function ($tag) use ($storeIds) {
            $tag->setData('store_ids', $storeIds)->save();
        });

        if ($updated) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 tag(s) have been updated.', $updated)
            );
        }

        return $this->backToGrid();
    }

    /**
     * @param mixed $record
     * @param Exception $e
     *
     * @return void
     */
    protected function reportRecordFailure($record, Exception $e): void
    {
        $this->messageManager->addErrorMessage(
            __('Error updating tag "%1": %2', $record->getName(), $e->getMessage())
        );
    }
}
