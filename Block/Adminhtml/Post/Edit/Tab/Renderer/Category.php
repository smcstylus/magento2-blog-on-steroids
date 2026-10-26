<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Category.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer;

use Magento\Catalog\Model\Category as CategoryModel;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Data\Form\Element\CollectionFactory;
use Magento\Framework\Data\Form\Element\Factory;
use Magento\Framework\Data\Form\Element\Multiselect;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Model\ResourceModel\Category\Collection;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory as BlogCategoryCollectionFactory;

/**
 * Class Category
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer
 */
class Category extends AbstractTermMultiselect
{
    use StoreAwareTerms;




    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Category constructor.
     *
     * @param Factory $factoryElement
     * @param CollectionFactory $factoryCollection
     * @param Escaper $escaper
     * @param BlogCategoryCollectionFactory $collectionFactory
     * @param AuthorizationInterface $authorization
     * @param UrlInterface $urlBuilder
     * @param array $data
     */
    public function __construct(
        Factory $factoryElement,
        CollectionFactory $factoryCollection,
        Escaper $escaper,
        BlogCategoryCollectionFactory $collectionFactory,
        AuthorizationInterface $authorization,
        UrlInterface $urlBuilder,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->authorization = $authorization;
        $this->_urlBuilder = $urlBuilder;
        $this->storeManager = $storeManager;

        parent::__construct($factoryElement, $factoryCollection, $escaper, $data);
    }


    /**
     * @return mixed
     */
    public function getCategoriesTree()
    {
        /* @var $collection \Magento\Catalog\Model\ResourceModel\Category\Collection */
        $collection = $this->collectionFactory->create()
            ->setOrder('name', 'ASC');

        $categoryById = [
            CategoryModel::TREE_ROOT_ID => [
                'value' => CategoryModel::TREE_ROOT_ID,
                'optgroup' => null,
            ],
        ];

        foreach ($collection as $category) {
            foreach ([$category->getId(), $category->getParentId()] as $categoryId) {
                if (!isset($categoryById[$categoryId])) {
                    $categoryById[$categoryId] = ['value' => $categoryId];
                }
            }

            $storeIds = $this->termStoreIds($category->getData('store_ids'));
            $categoryById[$category->getId()]['is_active'] = 1;
            $categoryById[$category->getId()]['label'] = $category->getName();
            // What the picker needs to narrow itself down to one store view,
            // and how to read when the store is ambiguous.
            $categoryById[$category->getId()]['stores'] = $storeIds;
            $categoryById[$category->getId()]['label_store'] = $category->getName()
                . $this->termStoreSuffix($storeIds);
            $categoryById[$category->getParentId()]['optgroup'][] = &$categoryById[$category->getId()];
        }

        return $categoryById[CategoryModel::TREE_ROOT_ID]['optgroup'];
    }


    protected function termOptions(): array
    {
        return $this->getCategoriesTree();
    }

    /**
     * @inheritdoc
     */

    /**
     * @return string
     */
    protected function termSlug(): string
    {
        return 'category';
    }

    /**
     * @return string
     */
    protected function termPlural(): string
    {
        return 'categories';
    }

    protected function getStoreManagerForTerms(): StoreManagerInterface
    {
        return $this->storeManager;
    }
}
