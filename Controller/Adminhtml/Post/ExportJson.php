<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Registry;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\ResourceModel\Post as PostResource;

class ExportJson extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    protected $fileFactory;
    protected $postFactory;
    protected $postResource;
    protected $registry;

    public function __construct(
        Context $context,
        FileFactory $fileFactory,
        PostFactory $postFactory,
        PostResource $postResource,
        Registry $registry
    ) {
        $this->fileFactory  = $fileFactory;
        $this->postFactory  = $postFactory;
        $this->postResource = $postResource;
        $this->registry     = $registry;
        parent::__construct($context);
    }

    public function execute()
    {
        $postId = (int)$this->getRequest()->getParam('id');
        $post   = $this->postFactory->create();
        $this->postResource->load($post, $postId);

        if (!$post->getId()) {
            $this->messageManager->addErrorMessage(__('Post not found.'));
            return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/post/index');
        }

        $data = $post->getData();
        unset($data['post_id'], $data['entity_id']);

        // Relations
        $data['_tags']       = $this->postResource->getTagIds($post);
        $data['_topics']     = $this->postResource->getTopicIds($post);
        $data['_categories'] = $this->postResource->getCategoryIds($post);
        $data['_products']   = $post->getProductsPosition();

        $fileName = 'post_' . ($post->getUrlKey() ?: $postId) . '_' . date('Ymd_His') . '.json';
        $content  = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $this->fileFactory->create($fileName, $content, DirectoryList::VAR_DIR, 'application/json');
    }
}
