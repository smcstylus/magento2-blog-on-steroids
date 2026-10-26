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
use SMCstylus\Blog\Model\ResourceModel\Tag\CollectionFactory as TagCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Topic\CollectionFactory as TopicCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;

class ImportAllCsv extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    protected $postFactory;
    protected $postResource;
    protected $collectionFactory;
    protected $tagCollectionFactory;
    protected $topicCollectionFactory;
    protected $categoryCollectionFactory;

    private Rows $rows;
    private ContentScan $contentScan;

    public function __construct(
        Context $context,
        PostFactory $postFactory,
        PostResource $postResource,
        CollectionFactory $collectionFactory,
        TagCollectionFactory $tagCollectionFactory,
        TopicCollectionFactory $topicCollectionFactory,
        CategoryCollectionFactory $categoryCollectionFactory,
        Rows $rows,
        ContentScan $contentScan
    ) {
        $this->postFactory              = $postFactory;
        $this->postResource             = $postResource;
        $this->collectionFactory        = $collectionFactory;
        $this->tagCollectionFactory     = $tagCollectionFactory;
        $this->topicCollectionFactory   = $topicCollectionFactory;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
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
                throw new LocalizedException(__('Please upload a valid CSV file.'));
            }

            $rows    = $this->parseCsv($file['tmp_name']);
            $headers = array_shift($rows);
            if (!$headers) {
                throw new LocalizedException(__('CSV file is empty or has no header row.'));
            }

            // Build url_key → ID lookup maps for relations
            $tagMap      = $this->buildUrlKeyMap($this->tagCollectionFactory);
            $topicMap    = $this->buildUrlKeyMap($this->topicCollectionFactory);
            $categoryMap = $this->buildUrlKeyMap($this->categoryCollectionFactory);

            // Build existing posts url_key → id map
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
            $relationFields = ['_tags', '_topics', '_categories', '_products'];

            foreach ($rows as $row) {
                if (count($row) !== count($headers)) {
                    $skipped['wrong number of columns'] = ($skipped['wrong number of columns'] ?? 0) + 1;
                    continue;
                }
                $data = array_combine($headers, $row);

                if (empty($data['url_key'])) {
                    $skipped['no url key'] = ($skipped['no url key'] ?? 0) + 1;
                    continue;
                }

                // Each record stands on its own: one that cannot be saved is
                // counted and named, and the rest still go in.
                try {

                // Extract relation columns
                $tagsRaw      = $data['_tags'] ?? '';
                $topicsRaw    = $data['_topics'] ?? '';
                $categoriesRaw = $data['_categories'] ?? '';
                $productsRaw  = $data['_products'] ?? '';

                // Remove relation and ID fields from main data
                foreach (array_merge($relationFields, ['post_id', 'entity_id']) as $f) {
                    unset($data[$f]);
                }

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

                // Resolve tags: pipe-separated url_keys → numeric ID array
                if ($tagsRaw !== '') {
                    $tagIds = $this->resolveUrlKeys($tagsRaw, $tagMap);
                    $post->setTagsIds($tagIds);
                }

                // Resolve topics
                if ($topicsRaw !== '') {
                    $topicIds = $this->resolveUrlKeys($topicsRaw, $topicMap);
                    $post->setTopicsIds($topicIds);
                }

                // Resolve categories
                if ($categoriesRaw !== '') {
                    $categoryIds = $this->resolveUrlKeys($categoriesRaw, $categoryMap);
                    $post->setCategoriesIds($categoryIds);
                }

                // Resolve products: "entity_id:position|entity_id:position"
                if ($productsRaw !== '') {
                    $productsData = $this->parseProducts($productsRaw);
                    $post->setProductsData($productsData);
                }

                $this->postResource->save($post);
                $isNew ? $imported++ : $updated++;
                } catch (\Exception $rowError) {
                    $failed[] = $data['url_key'] . ': ' . $rowError->getMessage();
                }
            }

            $msg = __('CSV import complete: %1 created, %2 updated.', $imported, $updated);
            $msg = (string)$msg . $this->rows->describe($skipped, $failed) . $this->contentScan->summarise($flagged);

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

    /**
     * Build url_key → ID map from a collection factory
     */
    private function buildUrlKeyMap($collectionFactory): array
    {
        $map = [];
        foreach ($collectionFactory->create() as $item) {
            $map[$item->getUrlKey()] = (int)$item->getId();
        }
        return $map;
    }

    /**
     * Resolve pipe-separated url_keys to numeric ID array
     */
    private function resolveUrlKeys(string $raw, array $map): array
    {
        $ids = [];
        foreach (explode('|', $raw) as $urlKey) {
            $urlKey = trim($urlKey);
            if ($urlKey !== '' && isset($map[$urlKey])) {
                $ids[] = $map[$urlKey];
            }
        }
        return $ids;
    }

    /**
     * Parse "entity_id:position|entity_id:position" into products data array
     */
    private function parseProducts(string $raw): array
    {
        $data = [];
        foreach (explode('|', $raw) as $entry) {
            $parts = explode(':', trim($entry));
            if (count($parts) === 2) {
                $data[(int)$parts[0]] = ['position' => (int)$parts[1]];
            }
        }
        return $data;
    }

    private function parseCsv(string $filePath): array
    {
        $rows = [];
        if (($fh = fopen($filePath, 'r')) === false) {
            throw new LocalizedException(__('Cannot open uploaded file.'));
        }
        // Skip BOM if present
        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fh);
        }
        while (($row = fgetcsv($fh, 0, ',', '"')) !== false) {
            $rows[] = $row;
        }
        fclose($fh);
        return $rows;
    }

}
