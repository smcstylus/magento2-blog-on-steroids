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

namespace SMCstylus\Blog\Controller\Adminhtml\Topic;

use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\Bulk as BulkAction;
use SMCstylus\Blog\Model\ResourceModel\Topic\CollectionFactory;
use SMCstylus\Blog\Model\TopicFactory;

class Bulk extends BulkAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::topic';
    private TopicFactory $entityFactory;
    private CollectionFactory $collectionFactory;

    public function __construct(Context $context, PageFactory $resultPageFactory, TopicFactory $entityFactory, CollectionFactory $collectionFactory)
    {
        $this->entityFactory = $entityFactory;
        $this->collectionFactory = $collectionFactory;
        parent::__construct($context, $resultPageFactory);
    }

    protected function getEntityLabel(): string { return 'Topics'; }
    protected function getEntityFactory() { return $this->entityFactory; }
    protected function getCollectionFactory() { return $this->collectionFactory; }
    protected function getActiveMenu(): string { return 'SMCstylus_Blog::topic'; }
    protected function prepareEntity($entity, array $data): void { $entity->addData($data); }
}
