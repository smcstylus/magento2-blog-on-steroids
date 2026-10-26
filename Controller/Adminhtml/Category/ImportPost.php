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

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Blog\Model\Import\ContentScan;
use SMCstylus\Blog\Model\Import\Rows;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

class ImportPost extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';

    protected $categoryFactory;
    protected $collectionFactory;
    protected $jsonFactory;

    private Rows $rows;
    private ContentScan $contentScan;

    public function __construct(
        Context $context,
        CategoryFactory $categoryFactory,
        CollectionFactory $collectionFactory,
        JsonFactory $jsonFactory,
        Rows $rows,
        ContentScan $contentScan
    ) {
        $this->categoryFactory = $categoryFactory;
        $this->collectionFactory = $collectionFactory;
        $this->jsonFactory = $jsonFactory;
        $this->rows = $rows;
        $this->contentScan = $contentScan;
        parent::__construct($context);
    }

    public function execute()
    {
        $result = $this->jsonFactory->create();

        try {
            $file = $this->getRequest()->getFiles('file')
                 ?: $this->getRequest()->getFiles('import_file');

            if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
                return $result->setData([
                    'success' => false,
                    'message' => 'Please upload a valid CSV file.'
                ]);
            }

            $rows = $this->parseCsv($file['tmp_name']);
            if (empty($rows)) {
                return $result->setData([
                    'success' => false,
                    'message' => 'CSV file is empty.'
                ]);
            }

            $headers = array_shift($rows);
            if (empty($headers)) {
                return $result->setData([
                    'success' => false,
                    'message' => 'CSV file has no header row.'
                ]);
            }

            // Get existing categories
            $existing = [];
            $collection = $this->collectionFactory->create();
            foreach ($collection as $cat) {
                $existing[$cat->getUrlKey()] = $cat->getId();
            }

            $imported = 0;
            $updated = 0;
            // Counted rather than passed over in silence: a row that
            // disappears without being mentioned is the whole reason an
            // import can look like it worked and leave records missing.
            $skipped = [];
            $errors = [];
            $flagged = [];
            $skipFields = ['category_id', 'path', 'level', 'children_count'];

            foreach ($rows as $rowIdx => $row) {
                if (count($row) !== count($headers)) {
                    $skipped['wrong number of columns'] = ($skipped['wrong number of columns'] ?? 0) + 1;
                    continue;
                }

                $data = array_combine($headers, $row);

                if (empty($data['url_key'])) {
                    $skipped['no url key'] = ($skipped['no url key'] ?? 0) + 1;
                    continue;
                }

                if ($data['url_key'] === 'root') {
                    // The root is structure, not a category anyone edits.
                    $skipped['the root category'] = ($skipped['the root category'] ?? 0) + 1;
                    continue;
                }

                try {
                    $urlKey = $data['url_key'];
                    $isNew = !isset($existing[$urlKey]);

                    if ($isNew) {
                        $category = $this->categoryFactory->create();
                    } else {
                        $category = $this->categoryFactory->create()->load($existing[$urlKey]);
                    }

                    // Read before it is stored, and reported afterwards: an import
                    // cannot know whether a script in a record belongs there, but
                    // the person running it can.
                    $carrying = $this->contentScan->scan($data);
                    if ($carrying !== []) {
                        $flagged[(string)($data['url_key'] ?? '?')] = $carrying;
                    }

                    foreach ($this->rows->toModelData($category, $data) as $field => $value) {
                        if (!in_array($field, $skipFields) && $value !== '') {
                            $category->setData($field, $value);
                        }
                    }

                    if ($isNew) {
                        $category->setData('path', '1/');
                        $category->setData('parent_id', 1);
                        $category->setData('children_count', 0);
                        $category->setData('created_at', date('Y-m-d H:i:s'));
                    }

                    $category->setData('updated_at', date('Y-m-d H:i:s'));
                    $category->save();

                    if ($isNew) {
                        $imported++;
                        $existing[$urlKey] = $category->getId();
                    } else {
                        $updated++;
                    }

                } catch (Exception $e) {
                    $errors[] = $data['url_key'] . ': ' . $e->getMessage();
                }
            }

            $message = "Import completed! Created: {$imported}, Updated: {$updated}.";
            $message .= $this->rows->describe($skipped) . $this->contentScan->summarise($flagged);
            if (!empty($errors)) {
                $message .= ' Errors: ' . count($errors) . '. First: ' . $errors[0];
            }

            return $result->setData([
                'success' => true,
                'message' => $message,
                'imported' => $imported,
                'updated' => $updated,
                'errors' => $errors
            ]);

        } catch (Exception $e) {
            return $result->setData([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ]);
        }
    }

    private function parseCsv(string $filePath): array
    {
        $rows = [];
        if (!file_exists($filePath)) {
            throw new LocalizedException(__('File not found'));
        }
        $fh = fopen($filePath, 'r');
        if (!$fh) {
            throw new LocalizedException(__('Cannot read file'));
        }
        while (($row = fgetcsv($fh, 0, ',', '"')) !== false) {
            $rows[] = $row;
        }
        fclose($fh);
        return $rows;
    }

}
