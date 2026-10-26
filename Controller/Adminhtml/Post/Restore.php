<?php
/**
 * SMCstylus_Blog – Restore posts from the bin.
 *
 * Puts back the status each post had when it was binned, so a post
 * that was live goes live again and a pending one stays pending.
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
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;

class Restore extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /** @var Filter */
    private Filter $filter;

    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $restored = 0;
            foreach ($collection as $post) {
                if (!$post->getTrashedAt()) {
                    continue;
                }
                $previous = $post->getTrashedPrevStatus();
                $post->setEnabled(
                    $previous === null ? (int)AuthorStatus::DISAPPROVED : (int)$previous
                );
                $post->setTrashedAt(null)
                    ->setTrashedPrevStatus(null)
                    ->save();
                $restored++;
            }
            $this->messageManager->addSuccessMessage(
                __('%1 post(s) restored from the bin.', $restored)
            );
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong restoring posts.'));
        }

        return $resultRedirect->setPath('*/*/bin');
    }
}
