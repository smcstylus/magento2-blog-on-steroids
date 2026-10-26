<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing MassDelete.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Author;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Author\CollectionFactory;

/**
 * Class MassDelete
 * @package SMCstylus\Blog\Controller\Adminhtml\Author
 */
class MassDelete extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::author';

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
     * Deletes the selected authors, refusing any that still owns a post so a
     * bulk action cannot orphan published content.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $removed = 0;

        foreach ($this->selectedRecords() as $author) {
            if ($author->hasPost()) {
                $this->messageManager->addWarningMessage(
                    __('One of the authors has post. You can not delete this one.')
                );

                continue;
            }

            try {
                $author->delete();
                $removed++;
            } catch (Exception $e) {
                $this->reportRecordFailure($author, $e);
            }
        }

        if ($removed) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 record(s) have been removed.', $removed)
            );
        }

        return $this->backToGrid();
    }
}
