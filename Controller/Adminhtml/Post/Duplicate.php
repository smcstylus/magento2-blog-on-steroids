<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Duplicate.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use SMCstylus\Blog\Controller\Adminhtml\Post;
use SMCstylus\Blog\Model\PostFactory;

/**
 * Class Duplicate
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class Duplicate extends Post
{
    /**
     * Duplicate constructor.
     *
     * Duplicating redirects to the copy it just saved, so unlike the other
     * create screens this one never forwards; the forward factory it used to
     * be given was assigned and never read.
     *
     * @param Context $context
     * @param Registry $registry
     * @param PostFactory $postFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        PostFactory $postFactory
    ) {
        parent::__construct($postFactory, $registry, $context);
    }

    /**
     * @return ResponseInterface|ResultInterface
     */
    public function execute()
    {
        $id = $this->getRequest()->getParam('id');
        if ($id) {
            try {
                $originalPost = $this->postFactory->create()->load($id);
                if (!$originalPost->getId()) {
                    throw new \Magento\Framework\Exception\LocalizedException(__('The post no longer exists.'));
                }

                $newPost = $this->postFactory->create();
                $newPost->setData($originalPost->getData());
                $newPost->setId(null);
                
                // Set unique URL key and append Duplicate to name
                $newPost->setName($originalPost->getName() . ' - Duplicate');
                $newPost->setUrlKey($originalPost->getUrlKey() . '-' . uniqid());
                $newPost->setEnabled(0); // Save as draft
                
                $newPost->save();

                $this->messageManager->addSuccessMessage(__('You duplicated the post.'));
                return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['id' => $newPost->getId()]);
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            }
        }
        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
