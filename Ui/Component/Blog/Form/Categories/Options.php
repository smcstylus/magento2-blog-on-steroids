<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

namespace SMCstylus\Blog\Ui\Component\Blog\Form\Categories;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category\Collection;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;

/**
 * Options tree for "Categories" field
 */
class Options implements OptionSourceInterface
{
    /**
     * @var CollectionFactory
     */
    protected $categoryCollectionFactory;

    /**
     * @var array
     */
    protected $categoriesTree;

    /**
     * Options constructor.
     *
     * @param CategoryCollectionFactory $categoryCollectionFactory
     */
    public function __construct(CategoryCollectionFactory $categoryCollectionFactory)
    {
        $this->categoryCollectionFactory = $categoryCollectionFactory;
    }

    /**
     * {@inheritdoc}
     */
    public function toOptionArray()
    {
        return $this->getCategoriesTree();
    }

    /**
     * @return mixed
     */
    public function getCategoriesTree()
    {
        if ($this->categoriesTree !== null) {
            return $this->categoriesTree;
        }

        // Every node indexed by id first, then each hung under its parent.
        // `is_active` comes from the category: it was 1 for all of them, a
        // catalog default, so a switched-off category looked live in the picker.
        $nodes = [Category::TREE_ROOT_ID => ['value' => Category::TREE_ROOT_ID, 'optgroup' => []]];
        $parents = [];

        foreach ($this->categoryCollectionFactory->create() as $category) {
            $id = (int)$category->getId();
            $nodes[$id] = ($nodes[$id] ?? []) + [
                'value' => $id,
                'label' => $category->getName(),
                'is_active' => (int)$category->getEnabled(),
            ];
            $parents[$id] = (int)$category->getParentId();
        }

        foreach ($parents as $id => $parentId) {
            $nodes[$parentId] ??= ['value' => $parentId];
            $nodes[$parentId]['optgroup'][] = &$nodes[$id];
        }

        return $this->categoriesTree = $nodes[Category::TREE_ROOT_ID]['optgroup'] ?? [];
    }
}
