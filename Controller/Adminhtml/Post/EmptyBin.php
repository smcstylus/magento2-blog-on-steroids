<?php
/**
 * SMCstylus_Blog – Empty the bin.
 *
 * The one place where posts are deleted for good, and it only ever
 * touches what is already in the bin.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultFactory;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;

class EmptyBin extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /**
     * @param Context $context
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        Context $context,
        CollectionFactory $collectionFactory
    ) {
        parent::__construct($context);
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        try {
            $collection = $this->collectionFactory->create();
            $collection->addFieldToFilter('trashed_at', ['notnull' => true]);
            $deleted = 0;
            foreach ($collection as $post) {
                $post->delete();
                $deleted++;
            }
            $this->messageManager->addSuccessMessage(
                $deleted
                    ? __('The bin was emptied: %1 post(s) permanently deleted.', $deleted)
                    : __('The bin was already empty.')
            );
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong emptying the bin.'));
        }

        return $resultRedirect->setPath('*/*/bin');
    }
}
