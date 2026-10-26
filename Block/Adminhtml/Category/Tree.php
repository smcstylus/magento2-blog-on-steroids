<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Tree.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Category;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory as CatalogCategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category\Tree as TreeResource;
use Magento\Framework\Data\Tree\Node;
use Magento\Framework\DataObject;
use Magento\Framework\DB\Helper;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Registry;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Model\ResourceModel\Category\Tree as BlogTreeResource;

/**
 * @method Tree setUseAjax($useAjax)
 * @method bool getUseAjax()
 */
class Tree extends \Magento\Catalog\Block\Adminhtml\Category\Tree
{
    /**
     * @var int Store filter frontend
     */
    protected $_blogStore;

    /**
     * @var \Magento\Store\Model\System\Store
     */
    protected $systemStore;

    /**
     * @var \Collator|false|null
     */
    private $collator;

    /**
     * Tree constructor.
     *
     * @param Context $context
     * @param TreeResource $categoryTree
     * @param Registry $registry
     * @param CatalogCategoryFactory $categoryFactory
     * @param EncoderInterface $jsonEncoder
     * @param Helper $resourceHelper
     * @param Session $backendSession
     * @param BlogTreeResource $blogCategoryTree
     * @param CategoryFactory $blogCategoryFactory
     * @param \Magento\Store\Model\System\Store $systemStore
     * @param array $data
     */
    public function __construct(
        Context $context,
        TreeResource $categoryTree,
        Registry $registry,
        CatalogCategoryFactory $categoryFactory,
        EncoderInterface $jsonEncoder,
        Helper $resourceHelper,
        Session $backendSession,
        BlogTreeResource $blogCategoryTree,
        CategoryFactory $blogCategoryFactory,
        \Magento\Store\Model\System\Store $systemStore,
        array $data = []
    ) {
        parent::__construct(
            $context,
            $categoryTree,
            $registry,
            $categoryFactory,
            $jsonEncoder,
            $resourceHelper,
            $backendSession,
            $data
        );

        $this->_categoryTree = $blogCategoryTree;
        $this->_categoryFactory = $blogCategoryFactory;
        $this->_withProductCount = false;
        $this->systemStore = $systemStore;
    }

    /**
     * @return string
     */
    public function getNodesUrl()
    {
        return $this->getUrl('smcstylus_blog/category/jsonTree');
    }

    /**
     * @return string
     */
    public function getMoveUrl()
    {
        return $this->getUrl('smcstylus_blog/category/move');
    }

    /**
     * @param array $args
     *
     * @return string
     */
    public function getSaveUrl(array $args = [])
    {
        return $this->getUrl('smcstylus_blog/category/save', $args + ['_current' => false, '_query' => false]);
    }

    /**
     * The category editor's address, bare: the tree template appends the
     * clicked node's id and store. `_query => false` drops a query string an
     * earlier URL left on the shared builder.
     *
     * @return string
     */
    public function getEditUrl()
    {
        return $this->getUrl('smcstylus_blog/category/edit', ['_query' => false]);
    }

    /**
     * @param null $parentNodeCategory
     * @param null $store
     *
     * @return array
     */
    public function getTree($parentNodeCategory = null, $store = null)
    {
        $this->_blogStore = $store;

        return parent::getTree($parentNodeCategory);
    }

    /**
     * Get category name
     *
     * @param DataObject $node
     *
     * @return string
     */
    public function buildNodeName($node)
    {
        $result = $this->escapeHtml($node->getName());

        if ($this->_withProductCount) {
            $result .= ' (' . $node->getProductCount() . ')';
        }

        $storeIds = $node->getStoreIds();
        if ($storeIds) {
            $ids = explode(',', $storeIds);
            if (in_array('0', $ids)) {
                $result .= ' <small style="color: #888;">[All Store Views]</small>';
            } else {
                $storeLabels = [];
                $stores = $this->systemStore->getStoreValuesForForm(false, true);
                foreach ($stores as $storeGroup) {
                    if (isset($storeGroup['value']) && is_array($storeGroup['value'])) {
                        foreach ($storeGroup['value'] as $store) {
                            if (in_array($store['value'], $ids)) {
                                $storeLabels[] = $store['label'];
                            }
                        }
                    }
                }
                if (!empty($storeLabels)) {
                    $result .= ' <small style="color: #888;">[' . implode(', ', $storeLabels) . ']</small>';
                }
            }
        }

        return $result;
    }

    /**
     * Get JSON of a tree node or an associative array
     *
     * @param Node|array $node
     * @param int $level
     *
     * @return array
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    protected function _getNodeJson($node, $level = 0)
    {
        // create a node from data array
        if (is_array($node)) {
            $node = new Node($node, 'category_id', new \Magento\Framework\Data\Tree());
        }

        $storeFilter = $this->getStoreFilter();
        $storeIds = $node->getStoreIds() ? explode(',', $node->getStoreIds() ?? '') : [];
        if ($storeFilter
            && !empty($storeIds)
            && !in_array(0, $storeIds, false)
            && !in_array($storeFilter, $storeIds, false)) {
            return [];
        }

        $node->setIsActive(true);

        if ($item = parent::_getNodeJson($node, $level)) {
            $item['url'] = $node->getData('url_key');
            $item['storeIds'] = $node->getData('store_ids');
            $item['allowDrag'] = $this->_isCategoryMoveable($node) && ($node->getLevel() == 0 ? false : true);
            $item['enabled'] = $node->getData('enabled');
            $item['sortName'] = (string)$node->getName();

            if (!empty($item['children'])) {
                // drop the children filtered out above, then show them alphabetically
                $item['children'] = array_values(array_filter($item['children']));
                usort($item['children'], function ($first, $second) {
                    return $this->compareNodeNames(
                        $first['sortName'] ?? $first['text'] ?? '',
                        $second['sortName'] ?? $second['text'] ?? ''
                    );
                });
            }

            return $item;
        }

        return [];
    }

    /**
     * Blog tree always starts at its own root: the `store` param only filters nodes,
     * it must not swap in the catalog root category of that store view.
     *
     * @param DataObject|null $parentNodeCategory
     * @param int $recursionLevel
     *
     * @return Node|null
     */
    public function getRoot($parentNodeCategory = null, $recursionLevel = 3)
    {
        if ($parentNodeCategory !== null && $parentNodeCategory->getId()) {
            return $this->getNode($parentNodeCategory, $recursionLevel);
        }

        $root = $this->_coreRegistry->registry('root');
        if ($root === null) {
            $rootId = Category::TREE_ROOT_ID;
            $tree = $this->_categoryTree->load(null, $recursionLevel);

            if ($this->getCategory()) {
                $tree->loadEnsuredNodes($this->getCategory(), $tree->getNodeById($rootId));
            }

            $tree->addCollectionData($this->getCategoryCollection());
            $root = $tree->getNodeById($rootId);

            if ($root) {
                $root->setIsVisible(true);
                $root->setName(__('Root'));
            }

            $this->_coreRegistry->register('root', $root);
        }

        return $root;
    }

    /**
     * Store view the tree is filtered by, 0 when showing every category
     *
     * @return int
     */
    public function getStoreFilter()
    {
        if ($this->_blogStore !== null) {
            return (int)$this->_blogStore;
        }

        return (int)$this->getRequest()->getParam('store');
    }

    /**
     * Compare two category names the way the admin language sorts them (diacritics included)
     *
     * @param string $first
     * @param string $second
     *
     * @return int
     */
    private function compareNodeNames($first, $second)
    {
        if ($this->collator === null) {
            // 'root' collation, not the PHP default: that one is en_US_POSIX here, which sorts by
            // code point (every uppercase name before every lowercase one). Root handles the
            // diacritics of all store languages in one list.
            $this->collator = class_exists(\Collator::class) ? new \Collator('root') : false;
        }

        return $this->collator ? $this->collator->compare($first, $second) : strnatcasecmp($first, $second);
    }

    /**
     * Return ids of root categories as array
     *
     * @return array
     */
    public function getRootIds()
    {
        $ids = $this->getData('root_ids');
        if ($ids === null) {
            $ids = [Category::TREE_ROOT_ID];
            $this->setData('root_ids', $ids);
        }

        return $ids;
    }

    /**
     * The breadcrumbs above a category's form, for when it is opened from the
     * tree without leaving the page.
     *
     * The method this overrides belongs to the catalog's category tree and
     * asks its resource for `setStoreId()->loadBreadcrumbsArray()`. The blog's
     * tree resource has neither, so opening any category from the tree ended
     * in "Call to undefined method ... Tree::setStoreId()". The categories on
     * the path are read here instead, root left out as the catalog does.
     *
     * @param string $path
     * @param string $javascriptVarName
     * @return string
     */
    public function getBreadcrumbsJavascript($path, $javascriptVarName)
    {
        $ids = array_values(array_filter(array_map('intval', explode('/', (string)$path))));

        if (!$ids) {
            return '';
        }

        $nodes = [];
        $onPath = $this->_categoryFactory->create()->getCollection()
            ->addFieldToFilter('category_id', ['in' => $ids])
            ->addFieldToFilter('level', ['gt' => 0])
            ->setOrder('level', 'ASC');

        foreach ($onPath as $category) {
            if ($node = $this->_getNodeJson($category->getData())) {
                $nodes[] = $node;
            }
        }

        if (!$nodes) {
            return '';
        }

        $script = 'require(["prototype"], function(){' . $javascriptVarName . ' = '
            . $this->_jsonEncoder->encode($nodes) . ';'
            . ($this->canAddSubCategory() ? '$("add_subcategory_button").show();' : '$("add_subcategory_button").hide();')
            . '});';

        return $this->secureRenderer->renderTag('script', [], $script, false);
    }
}
