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
use SMCstylus\Blog\Model\Import\ContentScan;
use SMCstylus\Blog\Model\Import\Rows;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\ResourceModel\Post as PostResource;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;

class ImportAllJson extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    protected $postFactory;
    protected $postResource;
    protected $collectionFactory;

    private Rows $rows;
    private ContentScan $contentScan;

    public function __construct(
        Context $context,
        PostFactory $postFactory,
        PostResource $postResource,
        CollectionFactory $collectionFactory,
        Rows $rows,
        ContentScan $contentScan
    ) {
        $this->postFactory       = $postFactory;
        $this->postResource      = $postResource;
        $this->collectionFactory = $collectionFactory;
        $this->rows = $rows;
        $this->contentScan = $contentScan;
        parent::__construct($context);
    }

    public function execute()
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $isAjax = $this->getRequest()->isXmlHttpRequest();

        try {
            $file = $this->getRequest()->getFiles('file')
                 ?: $this->getRequest()->getFiles('import_file');
            if (empty($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
                throw new LocalizedException(__('Please upload a valid JSON file.'));
            }

            $json  = file_get_contents($file['tmp_name']);
            $items = json_decode($json, true);
            if (!is_array($items)) {
                throw new LocalizedException(__('Invalid JSON file.'));
            }

            // Build url_key → id map
            $existing = [];
            foreach ($this->collectionFactory->create() as $p) {
                $existing[$p->getUrlKey()] = $p->getId();
            }

            $imported = $updated = 0;

            // Counted rather than passed over in silence: a row that
            // disappears without being mentioned is the whole reason an
            // import can look like it worked and leave records missing.
            $skipped = [];
            $failed = [];
            $flagged = [];

            foreach ($items as $data) {
                if (empty($data['url_key'])) {
                    $skipped['no url key'] = ($skipped['no url key'] ?? 0) + 1;
                    continue;
                }

                // Each record stands on its own: one that cannot be saved is
                // counted and named, and the rest still go in.
                try {

                $tagIds      = $data['_tags']       ?? null;
                $topicIds    = $data['_topics']     ?? null;
                $categoryIds = $data['_categories'] ?? null;
                $products    = $data['_products']   ?? null;

                unset($data['_tags'], $data['_topics'], $data['_categories'], $data['_products'],
                      $data['post_id'], $data['entity_id']);

                $urlKey = $data['url_key'];
                $post   = $this->postFactory->create();
                $isNew  = true;

                if (isset($existing[$urlKey])) {
                    $this->postResource->load($post, $existing[$urlKey]);
                    $isNew = false;
                }

                // Read before it is stored, and reported afterwards: an import
                // cannot know whether a script in a record belongs there, but
                // the person running it can.
                $carrying = $this->contentScan->scan($data);
                if ($carrying !== []) {
                    $flagged[(string)($data['url_key'] ?? '?')] = $carrying;
                }

                foreach ($this->rows->toModelData($post, $data) as $key => $value) {
                    $post->setData($key, $value);
                }

                if ($isNew) {
                    $post->setData('created_at', date('Y-m-d H:i:s'));
                }
                $post->setData('updated_at', date('Y-m-d H:i:s'));

                if ($tagIds !== null)      { $post->setTagsIds($tagIds); }
                if ($topicIds !== null)    { $post->setTopicsIds($topicIds); }
                if ($categoryIds !== null) { $post->setCategoriesIds($categoryIds); }
                if ($products !== null)    { $post->setProductsData($products); }

                $this->postResource->save($post);
                $isNew ? $imported++ : $updated++;
                } catch (\Exception $rowError) {
                    $failed[] = $data['url_key'] . ': ' . $rowError->getMessage();
                }
            }

            $msg = __('Content import complete: %1 created, %2 updated.%3%4', $imported, $updated, $this->rows->describe($skipped, $failed), $this->contentScan->summarise($flagged));

            if ($isAjax) {
                $json = $this->resultFactory->create(ResultFactory::TYPE_JSON);
                return $json->setData(['success' => true, 'message' => (string)$msg]);
            }

            $this->messageManager->addSuccessMessage($msg);
        } catch (LocalizedException $e) {
            if ($isAjax) {
                $json = $this->resultFactory->create(ResultFactory::TYPE_JSON);
                return $json->setData(['success' => false, 'message' => $e->getMessage()]);
            }
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (Exception $e) {
            if ($isAjax) {
                $json = $this->resultFactory->create(ResultFactory::TYPE_JSON);
                return $json->setData(['success' => false, 'message' => __('Import failed: %1', $e->getMessage())]);
            }
            $this->messageManager->addErrorMessage(__('Import failed: %1', $e->getMessage()));
        }

        return $redirect->setPath('smcstylus_blog/post/index');
    }
}
