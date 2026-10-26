<?php
/**
 * SMCstylus_Blog – Move selected posts to the bin.
 *
 * The listing's mass action. See MoveToBin for what "bin" means:
 * switched off and timestamped, never deleted.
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
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;

class MassBin extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /** @var Filter */
    private Filter $filter;

    /** @var CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var DateTime */
    private DateTime $date;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param DateTime $date
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        DateTime $date
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->date = $date;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $moved = 0;
            foreach ($collection as $post) {
                $post->setTrashedPrevStatus((int)$post->getEnabled())
                    ->setEnabled((int)AuthorStatus::DISAPPROVED)
                    ->setTrashedAt($this->date->gmtDate())
                    ->save();
                $moved++;
            }
            $this->messageManager->addSuccessMessage(
                __('%1 post(s) moved to the bin.', $moved)
            );
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong moving posts to the bin.'));
        }

        return $resultRedirect->setPath('*/*/');
    }
}
