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
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Post as PostResource;

class ExportAllJson extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    protected $fileFactory;
    protected $collectionFactory;
    protected $postResource;

    public function __construct(
        Context $context,
        FileFactory $fileFactory,
        CollectionFactory $collectionFactory,
        PostResource $postResource
    ) {
        $this->fileFactory       = $fileFactory;
        $this->collectionFactory = $collectionFactory;
        $this->postResource      = $postResource;
        parent::__construct($context);
    }

    public function execute()
    {
        $posts = [];
        foreach ($this->collectionFactory->create() as $post) {
            $data = $post->getData();
            unset($data['post_id'], $data['entity_id']);

            $data['_tags']       = $this->postResource->getTagIds($post);
            $data['_topics']     = $this->postResource->getTopicIds($post);
            $data['_categories'] = $this->postResource->getCategoryIds($post);
            $data['_products']   = $post->getProductsPosition();

            $posts[] = $data;
        }

        $fileName = 'blog_posts_content_' . date('Ymd_His') . '.json';
        $content  = json_encode($posts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return $this->fileFactory->create($fileName, $content, DirectoryList::VAR_DIR, 'application/json');
    }
}
