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

namespace SMCstylus\Blog\Controller\Adminhtml\Comment;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Comment\CollectionFactory;

/**
 * Class MassDelete
 * @package SMCstylus\Blog\Controller\Adminhtml\Comment
 */
class MassDelete extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::comment';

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
     * Deletes the selected comments one by one so the total can be reported.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $comments = $this->selectedRecords();

        try {
            $deleted = 0;
            foreach ($comments as $comment) {
                $comment->delete();
                $deleted++;
            }

            $this->messageManager->addSuccessMessage(
                __('Total of %1 comments has been deleted.', $deleted)
            );
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Something wrong when delete Comments.'));
        }

        return $this->backToGrid();
    }
}
