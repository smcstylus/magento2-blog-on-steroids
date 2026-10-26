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

class ExportCsv extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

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
        // Everything the table holds. The article itself comes last so the
        // columns before it stay readable in a spreadsheet; leaving it out
        // made this look like a backup while carrying none of the writing.
        $columns    = ['post_id','name','short_description','url_key','store_ids','enabled',
                       'views','in_rss','allow_comment','layout','post_style',
                       'image','author_id','modifier_id','publish_date',
                       'meta_title','meta_description','meta_keywords','meta_robots',
                       'import_source','translation_group_id',
                       'trashed_at','trashed_prev_status',
                       'created_at','updated_at','post_content'];
        $items = [];
        foreach ($collection as $item) {
            $row = [];
            foreach ($columns as $col) {
                $row[$col] = (string)($item->getData($col) ?? '');
            }
            $items[] = $row;
        }

        if ($format === 'xml') {
            $fileName = 'blog_posts_' . date('Ymd_His') . '.xml';
            $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><posts/>');
            foreach ($items as $row) {
                $node = $xml->addChild('post');
                foreach ($row as $key => $val) {
                    $node->addChild($key, htmlspecialchars($val));
                }
            }
            return $this->fileFactory->create($fileName, $xml->asXML(), DirectoryList::VAR_DIR, 'text/xml');
        }

        $fileName = 'blog_posts_' . date('Ymd_His') . '.csv';
        $rows = ['"' . implode('","', $columns) . '"'];
        foreach ($items as $row) {
            $rows[] = implode(',', array_map(fn($v) => '"' . str_replace('"', '""', $v) . '"', $row));
        }
        return $this->fileFactory->create($fileName, implode("\n", $rows), DirectoryList::VAR_DIR, 'text/csv');
    }
}
