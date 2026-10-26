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

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\ResourceModel\Post as PostResource;

class ImportJson extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    protected $postFactory;
    protected $postResource;

    public function __construct(
        Context $context,
        PostFactory $postFactory,
        PostResource $postResource
    ) {
        $this->postFactory  = $postFactory;
        $this->postResource = $postResource;
        parent::__construct($context);
    }

    public function execute()
    {
        $postId   = (int)$this->getRequest()->getParam('id');
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        try {
            $file = $this->getRequest()->getFiles('file')
                 ?: $this->getRequest()->getFiles('import_file');
            if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
                throw new LocalizedException(__('Please upload a valid JSON file.'));
            }

            $json = file_get_contents($file['tmp_name']);
            $data = json_decode($json, true);
            if (!is_array($data)) {
                throw new LocalizedException(__('Invalid JSON file.'));
            }

            $post = $this->postFactory->create();
            $this->postResource->load($post, $postId);
            if (!$post->getId()) {
                throw new LocalizedException(__('Post not found.'));
            }

            // Extract relations before setting data
            $tagIds      = $data['_tags']       ?? null;
            $topicIds    = $data['_topics']     ?? null;
            $categoryIds = $data['_categories'] ?? null;
            $products    = $data['_products']   ?? null;

            unset($data['_tags'], $data['_topics'], $data['_categories'], $data['_products'],
                  $data['post_id'], $data['entity_id']);

            // Keep the current ID — we're overwriting this post
            foreach ($data as $key => $value) {
                $post->setData($key, $value);
            }
            $post->setData('updated_at', date('Y-m-d H:i:s'));

            if ($tagIds !== null) {
                $post->setTagsIds($tagIds);
            }
            if ($topicIds !== null) {
                $post->setTopicsIds($topicIds);
            }
            if ($categoryIds !== null) {
                $post->setCategoriesIds($categoryIds);
            }
            if ($products !== null) {
                $post->setProductsData($products);
            }

            $this->postResource->save($post);

            $this->messageManager->addSuccessMessage(__('Post imported successfully.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Import failed: %1', $e->getMessage()));
        }

        return $redirect->setPath('smcstylus_blog/post/edit', ['id' => $postId]);
    }
}
