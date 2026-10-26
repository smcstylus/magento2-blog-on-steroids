<?php
/**
 * SMCstylus_Blog – Move one post to the bin.
 *
 * Nothing is deleted here. The post remembers the status it had, is
 * switched off so the storefront stops showing it, and gets a bin
 * timestamp. Restore puts the remembered status back; only Empty Bin
 * removes anything for good.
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
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;
use SMCstylus\Blog\Model\PostFactory;

class MoveToBin extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /** @var PostFactory */
    private PostFactory $postFactory;

    /** @var DateTime */
    private DateTime $date;

    /**
     * @param Context $context
     * @param PostFactory $postFactory
     * @param DateTime $date
     */
    public function __construct(
        Context $context,
        PostFactory $postFactory,
        DateTime $date
    ) {
        parent::__construct($context);
        $this->postFactory = $postFactory;
        $this->date = $date;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $post = $this->postFactory->create()->load((int)$this->getRequest()->getParam('id'));

        if (!$post->getId()) {
            $this->messageManager->addErrorMessage(__('This post no longer exists.'));

            return $resultRedirect->setPath('*/*/');
        }

        try {
            $post->setTrashedPrevStatus((int)$post->getEnabled())
                ->setEnabled((int)AuthorStatus::DISAPPROVED)
                ->setTrashedAt($this->date->gmtDate())
                ->save();
            $this->messageManager->addSuccessMessage(
                __('"%1" was moved to the bin.', $post->getName())
            );
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Something went wrong moving the post to the bin.'));
        }

        return $resultRedirect->setPath('*/*/');
    }
}
