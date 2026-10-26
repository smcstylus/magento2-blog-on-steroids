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

namespace SMCstylus\Blog\Controller\Adminhtml\Tag;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Blog\Model\Import\ContentScan;
use SMCstylus\Blog\Model\Import\Rows;
use SMCstylus\Blog\Model\TagFactory;
use SMCstylus\Blog\Model\ResourceModel\Tag\CollectionFactory;

class ImportPost extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::tag';

    protected $tagFactory;
    protected $collectionFactory;
    private Rows $rows;
    private ContentScan $contentScan;

    public function __construct(
        Context $context,
        TagFactory $tagFactory,
        CollectionFactory $collectionFactory,
        Rows $rows,
        ContentScan $contentScan
    ) {
        $this->tagFactory = $tagFactory;
        $this->collectionFactory = $collectionFactory;
        $this->rows = $rows;
        $this->contentScan = $contentScan;
        parent::__construct($context);
    }

    public function execute()
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        try {
            $file = $this->getRequest()->getFiles('file')
                 ?: $this->getRequest()->getFiles('import_file');
            if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
                throw new LocalizedException(__('Please upload a valid CSV file.'));
            }

            $rows    = $this->parseCsv($file['tmp_name']);
            $headers = array_shift($rows);
            if (!$headers) {
                throw new LocalizedException(__('CSV file is empty or has no header row.'));
            }

            // Build key→url_key lookup for existing tags
            $existing = [];
            foreach ($this->collectionFactory->create() as $item) {
                $existing[$item->getUrlKey()] = $item->getId();
            }

            $imported = $updated = 0;
            // Counted rather than passed over in silence: a row that
            // disappears without being mentioned is the whole reason an
            // import can look like it worked and leave records missing.
            $skipped = [];
            $failed = [];
            $flagged = [];
            $skipFields = ['tag_id'];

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

                // Upsert by url_key — prevents duplicate URL keys
                if (isset($existing[$data['url_key']])) {
                    $tag = $this->tagFactory->create()->load($existing[$data['url_key']]);
                    $isNew = false;
                } else {
                    $tag = $this->tagFactory->create();
                    $isNew = true;
                }

                // Read before it is stored, and reported afterwards: an import
                // cannot know whether a script in a record belongs there, but
                // the person running it can.
                $carrying = $this->contentScan->scan($data);
                if ($carrying !== []) {
                    $flagged[(string)($data['url_key'] ?? '?')] = $carrying;
                }

                foreach ($this->rows->toModelData($tag, $data) as $field => $value) {
                    if (in_array($field, $skipFields)) {
                        continue;
                    }
                    $tag->setData($field, $value);
                }

                // Ensure timestamps
                if ($isNew) {
                    $tag->setData('created_at', date('Y-m-d H:i:s'));
                }
                $tag->setData('updated_at', date('Y-m-d H:i:s'));

                $tag->save();
                $isNew ? $imported++ : $updated++;
                } catch (\Exception $rowError) {
                    $failed[] = $data['url_key'] . ': ' . $rowError->getMessage();
                }
            }

            $this->messageManager->addSuccessMessage(
                __('Import complete: %1 created, %2 updated.%3%4', $imported, $updated, $this->rows->describe($skipped, $failed), $this->contentScan->summarise($flagged))
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Import failed: %1', $e->getMessage()));
        }

        return $redirect->setPath('smcstylus_blog/tag/index');
    }

    private function parseCsv(string $filePath): array
    {
        $rows = [];
        if (($fh = fopen($filePath, 'r')) === false) {
            throw new LocalizedException(__('Cannot open uploaded file.'));
        }
        while (($row = fgetcsv($fh, 0, ',', '"')) !== false) {
            $rows[] = $row;
        }
        fclose($fh);
        return $rows;
    }

}
