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

use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\Bulk as BulkAction;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

class Bulk extends BulkAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';
    private CategoryFactory $entityFactory;
    private CollectionFactory $collectionFactory;

    public function __construct(Context $context, PageFactory $resultPageFactory, CategoryFactory $entityFactory, CollectionFactory $collectionFactory)
    {
        $this->entityFactory = $entityFactory;
        $this->collectionFactory = $collectionFactory;
        parent::__construct($context, $resultPageFactory);
    }

    protected function getEntityLabel(): string { return 'Categories'; }
    protected function getEntityFactory() { return $this->entityFactory; }
    protected function getCollectionFactory() { return $this->collectionFactory; }
    protected function getActiveMenu(): string { return 'SMCstylus_Blog::category'; }

    protected function prepareEntity($entity, array $data): void
    {
        $parent = $this->entityFactory->create()->load(1);
        $entity->addData($data)->setParentId(1)->setPath((string)$parent->getPath());
    }
}
