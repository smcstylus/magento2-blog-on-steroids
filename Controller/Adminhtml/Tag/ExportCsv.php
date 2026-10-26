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

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use SMCstylus\Blog\Model\ResourceModel\Tag\CollectionFactory;

class ExportCsv extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::tag';

    protected $fileFactory;
    protected $collectionFactory;

    public function __construct(Context $context, FileFactory $fileFactory, CollectionFactory $collectionFactory)
    {
        $this->fileFactory = $fileFactory;
        $this->collectionFactory = $collectionFactory;
        parent::__construct($context);
    }

    public function execute()
    {
        $format     = $this->getRequest()->getParam('format', 'csv');
        $collection = $this->collectionFactory->create();
        $columns    = ['tag_id','name','url_key','description','store_ids','enabled',
                       'meta_title','meta_description','meta_keywords','meta_robots','import_source',
                       'translation_group_id','created_at','updated_at'];
        $items = [];
        foreach ($collection as $item) {
            $row = [];
            foreach ($columns as $col) {
                $row[$col] = (string)($item->getData($col) ?? '');
            }
            $items[] = $row;
        }

        if ($format === 'xml') {
            $fileName = 'blog_tags_' . date('Ymd_His') . '.xml';
            $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><tags/>');
            foreach ($items as $row) {
                $node = $xml->addChild('tag');
                foreach ($row as $key => $val) {
                    $node->addChild($key, htmlspecialchars($val));
                }
            }
            return $this->fileFactory->create($fileName, $xml->asXML(), DirectoryList::VAR_DIR, 'text/xml');
        }

        $fileName = 'blog_tags_' . date('Ymd_His') . '.csv';
        $rows = ['"' . implode('","', $columns) . '"'];
        foreach ($items as $row) {
            $rows[] = implode(',', array_map(fn($v) => '"' . str_replace('"', '""', $v) . '"', $row));
        }
        return $this->fileFactory->create($fileName, implode("\n", $rows), DirectoryList::VAR_DIR, 'text/csv');
    }
}
