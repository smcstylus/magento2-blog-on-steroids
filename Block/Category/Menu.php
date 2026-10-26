<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Menu.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Category;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Api\Data\CategoryInterface;
use SMCstylus\Blog\Helper\Data as HelperData;
use SMCstylus\Blog\Model\Category;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Model\ResourceModel\Category\Collection;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

/**
 * Class Menu
 * @package SMCstylus\Blog\Block\Category
 */
class Menu extends Template
{
    /**
     * Enabled categories grouped by the parent they hang under, or null
     * until the first lookup builds it.
     *
     * @var array<int, CategoryInterface[]>|null
     */
    private $childrenByParent;

    /**
     * @var CollectionFactory
     */
    protected $categoryCollection;

    /**
     * @var CategoryFactory
     */
    protected $category;

    /**
     * @var HelperData
     */
    protected $helper;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * Menu constructor.
     *
     * @param Context $context
     * @param CollectionFactory $collectionFactory
     * @param CategoryFactory $categoryFactory
     * @param HelperData $helperData
     * @param StoreManagerInterface $storeManager
     * @param array $data
     */
    public function __construct(
        Context $context,
        CollectionFactory $collectionFactory,
        CategoryFactory $categoryFactory,
        HelperData $helperData,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->categoryCollection = $collectionFactory;
        $this->category           = $categoryFactory;
        $this->helper             = $helperData;
        $this->storeManager       = $storeManager;

        parent::__construct($context, $data);
    }

    /**
     * @param $id
     *
     * @return CategoryInterface[]
     * @throws NoSuchEntityException
     */
    public function getChildCategory($id)
    {
        // Served from the one query the index builds, so walking the tree does
        // not ask the database once per category.
        return $this->getChildrenByParent()[(int)$id] ?? [];
    }

    /**
     * Groups every enabled category of this store by its parent.
     *
     * The menu walks the tree recursively, so asking for one category's
     * children used to run one query per category - a blog with fifty
     * categories meant fifty queries on every page showing the menu.
     *
     * @return array<int, CategoryInterface[]>
     * @throws NoSuchEntityException
     */
    private function getChildrenByParent()
    {
        if ($this->childrenByParent !== null) {
            return $this->childrenByParent;
        }

        $collection = $this->categoryCollection->create()->addAttributeToFilter('enabled', '1');
        $this->helper->addStoreFilter($collection, $this->storeManager->getStore()->getId());

        // Children follow the position their parents are already sorted by; the
        // per-category query this replaces carried no ORDER BY at all, so they
        // came back in whatever order the key gave.
        $collection->getSelect()->order(['position ASC', 'category_id ASC']);

        $index = [];

        foreach ($collection as $category) {
            $index[(int)$category->getParentId()][$category->getId()] = $category;
        }

        $this->childrenByParent = $index;

        return $index;
    }

    /**
     * @return Collection
     * @throws NoSuchEntityException
     */
    public function getCollections()
    {
        $collection = $this->categoryCollection->create()
            ->addAttributeToFilter('level', '1')
            ->addAttributeToFilter('enabled', '1')
            ->setOrder('position', 'ASC');

        return $this->helper->addStoreFilter($collection, $this->storeManager->getStore()->getId());
    }

    /**
     * @param Category $parentCategory
     *
     * @return string
     */
    public function getMenuHtml($parentCategory)
    {
        $level = (int)$parentCategory->getLevel();
        $url = $this->helper->getBlogUrl('category/' . $parentCategory->getUrlKey());

        // The template prints this with @noEscape because the markup is built
        // here, so the name and the address have to be escaped here too.
        $html = '<li class="level' . $level . ' category-item ui-menu-item" role="presentation">'
            . '<a href="' . $this->escapeUrl($url) . '" class="ui-corner-all" tabindex="-1" role="menuitem">'
            . '<span>' . $this->escapeHtml($parentCategory->getName()) . '</span></a>';

        $children = $this->getChildCategory($parentCategory->getId());

        if ($children) {
            $html .= '<ul class="level' . $level . ' submenu ui-menu ui-widget'
                . ' ui-widget-content ui-corner-all"'
                . ' role="menu" aria-expanded="false" style="display: none; top: 47px; left: -0.15625px;"'
                . ' aria-hidden="true">';

            foreach ($children as $child) {
                $html .= $this->getMenuHtml($child);
            }

            $html .= '</ul>';
        }

        return $html . '</li>';
    }

    /**
     * @param Category $parentCategory
     *
     * @return string
     */
    public function getPortoMenuHtml($parentCategory)
    {
        $level = (int)$parentCategory->getLevel();
        $url = $this->helper->getBlogUrl('category/' . $parentCategory->getUrlKey());

        $html = '<li class="ui-menu-item level' . $level . ' parent" role="presentation">'
            . '<div class="open-children-toggle"></div>'
            . '<a href="' . $this->escapeUrl($url) . '" class="ui-corner-all" tabindex="-1" role="menuitem">'
            . '<span>' . $this->escapeHtml($parentCategory->getName()) . '</span></a>';

        $children = $this->getChildCategory($parentCategory->getId());

        if ($children) {
            $html .= '<ul class="subchildmenu level' . $level . ''
                . ' ui-widget-content ui-corner-all"'
                . ' role="menu" aria-expanded="false"'
                . ' aria-hidden="true">';

            foreach ($children as $child) {
                // Porto markup all the way down: this used to hand its children
                // to getMenuHtml(), so anything below the first level lost the
                // toggle that opens it.
                $html .= $this->getPortoMenuHtml($child);
            }

            $html .= '</ul>';
        }

        return $html . '</li>';
    }

    /**
     * @return \Magento\Framework\Phrase|mixed
     * @throws NoSuchEntityException
     */
    public function getBlogHomePageTitle()
    {
        $configured = $this->helper->getBlogConfig('display/name', $this->helper->getCurrentStoreId());

        return $configured ?: __('Blog');
    }

    /**
     * @return string
     */
    public function getBlogHomeUrl()
    {
        return $this->helper->getBlogUrl('');
    }


    public function getBlogUrlByUrlKey($urlKey)
    {
        return $this->helper->getBlogUrl('category/' . $urlKey);
    }

    public function getChildDataCate($category)
    {
        $childData = [];

        foreach ($this->getChildCategory($category->getId()) as $child) {
            $childData[] = [
                'name'             => $child->getName(),
                'id'               => 'mg-blog' . $child->getId(),
                'url'              => $this->getBlogUrlByUrlKey($child->getUrlKey()),
                'image'            => false,
                'has_active'       => false,
                'is_active'        => false,
                'is_category'      => true,
                'is_parent_active' => true,
                'position'         => null,
                // Every child used to report the literal path "1/2/38".
                'path'             => $child->getPath(),
                'childData'        => $this->getChildDataCate($child)
            ];
        }

        return $childData;
    }

    /**
     * Get Blog Helper instance
     *
     * @return HelperData
     */
    public function getHelper()
    {
        return $this->helper;
    }
}
