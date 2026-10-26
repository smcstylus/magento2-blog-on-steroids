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

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * Class MassStatus
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class MassStatus extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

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
     * Enables or disables the selected posts.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $posts = $this->selectedRecords();
        $status = (int)$this->getRequest()->getParam('status');

        $updated = $this->updateEach($posts, static function ($post) use ($status) {
            $post->setEnabled($status)->save();
        });

        if ($updated) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 record(s) have been updated.', $updated)
            );
        }

        return $this->backToGrid();
    }
}
