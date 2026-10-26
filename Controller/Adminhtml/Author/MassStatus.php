<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing MassStatus.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Author;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Author\CollectionFactory;

/**
 * Class MassStatus
 * @package SMCstylus\Blog\Controller\Adminhtml\Author
 */
class MassStatus extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::author';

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
     * Moves the selected authors to the requested status.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $authors = $this->selectedRecords();
        $status = (int)$this->getRequest()->getParam('status');

        $updated = $this->updateEach($authors, static function ($author) use ($status) {
            $author->setStatus($status)->save();
        });

        if ($updated) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 record(s) have been updated.', $updated)
            );
        }

        return $this->backToGrid();
    }
}
