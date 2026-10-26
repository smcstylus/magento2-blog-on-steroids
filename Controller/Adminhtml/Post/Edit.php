<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Edit.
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
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\BuildsAdminPage;
use SMCstylus\Blog\Controller\Adminhtml\Post;
use SMCstylus\Blog\Model\PostFactory;

/**
 * Class Edit
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class Edit extends Post
{
    use BuildsAdminPage;

    /**
     * Edit constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param PostFactory $postFactory
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        PostFactory $postFactory,
        PageFactory $resultPageFactory
    ) {
        parent::__construct($postFactory, $registry, $context);

        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * The post edit form, restoring anything a failed save left behind.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $post = $this->initPost();
        if (!$post) {
            return $this->missingRecordRedirect();
        }

        $data = $this->_session->getData('smcstylus_blog_post_data', true);
        if (!empty($data)) {
            // Laid over the record as loaded, not in place of it: setData()
            // dropped every field the form had not resent, the id among them.
            $post->addData($data);
        }

        $this->coreRegistry->register('smcstylus_blog_post', $post);

        // A post being duplicated is titled as a new one, not as its source.
        $duplicate = $this->getRequest()->getParam('duplicate');
        $title = $post->getId() && !$duplicate
            ? $post->getName()
            : __('SMCstylus Blog on Steroids | New Post');

        return $this->adminPage('SMCstylus_Blog::post', __('Posts'), $title);
    }
}
