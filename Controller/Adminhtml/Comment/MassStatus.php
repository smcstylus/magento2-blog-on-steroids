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

namespace SMCstylus\Blog\Controller\Adminhtml\Comment;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Comment\CollectionFactory;

/**
 * Class MassStatus
 * @package SMCstylus\Blog\Controller\Adminhtml\Comment
 */
class MassStatus extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::comment';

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
     * Moves the selected comments to the requested status, announcing each one
     * so notification listeners still fire per comment.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $status = (int)$this->getRequest()->getParam('status');
        $comments = $this->selectedRecords();

        $updated = $this->updateEach($comments, function ($comment) use ($status) {
            $comment->setStatus($status)->save();
            $this->_eventManager->dispatch('blog_post_comment', ['comment_data' => $comment]);
        });

        if ($updated) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 record(s) have been updated.', $updated)
            );
        }

        return $this->backToGrid();
    }

    /**
     * A comment has no name to quote back, so the failure is reported plainly.
     *
     * @param mixed $record
     * @param Exception $e
     *
     * @return void
     */
    protected function reportRecordFailure($record, Exception $e): void
    {
        $this->_getSession()->addException($e, __('Something went wrong while updating status'));
    }
}
