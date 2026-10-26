<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Form.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Category\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Button;
use Magento\Catalog\Block\Adminhtml\Category\AbstractCategory;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category\Tree;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Phrase;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\BlockInterface;
use SMCstylus\Blog\Model\CategoryFactory as BlogCategoryFactory;
use SMCstylus\Blog\Model\ResourceModel\Category\Tree as BlogResourceTree;

/**
 * Class Form
 * @package SMCstylus\Blog\Block\Adminhtml\Category\Edit
 */
class Form extends AbstractCategory
{
    /**
     * @var array Additional buttons
     */
    public $additionalButtons = [];

    /**
     * @var string Block template
     */
    protected $_template = 'category/edit/form.phtml';

    /**
     * @var EncoderInterface
     */
    public $jsonEncoder;

    /**
     * Form constructor.
     *
     * @param Context $context
     * @param Tree $categoryTree
     * @param Registry $registry
     * @param CategoryFactory $categoryFactory
     * @param BlogResourceTree $blogCategoryTree
     * @param BlogCategoryFactory $blogCategoryFactory
     * @param EncoderInterface $jsonEncoder
     * @param array $data
     */
    public function __construct(
        Context $context,
        Tree $categoryTree,
        Registry $registry,
        CategoryFactory $categoryFactory,
        BlogResourceTree $blogCategoryTree,
        BlogCategoryFactory $blogCategoryFactory,
        EncoderInterface $jsonEncoder,
        array $data = []
    ) {
        parent::__construct($context, $categoryTree, $registry, $categoryFactory, $data);

        $this->jsonEncoder      = $jsonEncoder;
        $this->_categoryTree    = $blogCategoryTree;
        $this->_categoryFactory = $blogCategoryFactory;
    }

    /**
     * @return AbstractCategory
     * @throws LocalizedException
     */
    protected function _prepareLayout()
    {
        $category   = $this->getCategory();
        $categoryId = (int) $category->getId();
        // 0 when we create Blog Category, otherwise some value for editing Blog Category

        $this->setChild(
            'tabs',
            $this->getLayout()->createBlock(Tabs::class, 'tabs')
        );

        // Back button
        $this->addButton('back', [
            'id'      => 'back',
            'label'   => __('Back'),
            'onclick' => "setLocation('" . $this->getUrl('smcstylus_blog/category/index') . "')",
            'class'   => 'back'
        ]);

        // Save button
        $this->addButton('save', [
            'id'             => 'save',
            'label'          => __('Save Category'),
            'class'          => 'save primary save-category',
            'data_attribute' => [
                'mage-init' => [
                    'SMCstylus_Blog/category/edit' => [
                        'url'  => $this->getSaveUrl(),
                        'ajax' => true
                    ]
                ]
            ]
        ]);

        // Delete button
        if ($categoryId && $categoryId != 1 && !$this->getRequest()->getParam('duplicate')) {
            $this->addButton('delete', [
                'id'      => 'delete',
                'label'   => __('Delete Category'),
                'onclick' => "categoryDelete('" . $this->getUrl('smcstylus_blog/*/delete', ['_current' => true]) . "')",
                'class'   => 'delete'
            ]);
        }

        // Reset button
        $resetPath = $categoryId ? 'smcstylus_blog/*/edit' : 'smcstylus_blog/*/add';
        $this->addButton('reset', [
            'id'      => 'reset',
            'label'   => __('Reset'),
            'onclick' => "categoryReset('" . $this->getUrl($resetPath, ['_current' => true]) . "',false)",
            'class'   => 'reset'
        ]);

        return parent::_prepareLayout();
    }

    /**
     * Retrieve additional buttons html
     *
     * @return string
     */
    public function getAdditionalButtonsHtml()
    {
        $rendered = [];

        foreach ($this->additionalButtons as $childName) {
            $rendered[] = $this->getChildHtml($childName);
        }

        return implode('', $rendered);
    }

    /**
     * @return mixed
     */
    public function isAjax()
    {
        return $this->getRequest()->isAjax();
    }

    /**
     * Where the Save button posts. A duplicate posts back flagged, so that
     * Save starts it as a new category instead of updating its source.
     *
     * @param array $args
     *
     * @return string
     */
    public function getSaveUrl(array $args = [])
    {
        $flags = $this->getCategory()->getDuplicate() ? ['duplicate' => true] : [];

        return $this->getUrl('smcstylus_blog/category/save', $args + $flags + ['_current' => false, '_query' => false]);
    }

    /**
     * The category editor's address, bare: the tree appends the category's id.
     * `_query => false` drops a query string an earlier URL left on the shared
     * builder; nothing else is needed, as a URL starts with no route params.
     *
     * @return string
     */
    public function getEditUrl()
    {
        return $this->getUrl('smcstylus_blog/category/edit', ['_query' => false]);
    }

    /**
     * @param string $alias
     * @param array $config
     *
     * @return $this
     * @throws LocalizedException
     */
    public function addAdditionalButton($alias, $config)
    {
        if (isset($config['name'])) {
            $config['element_name'] = $config['name'];
        }

        // With a toolbar on the page the button belongs to it; without one the
        // form carries the button itself and has to remember it.
        if ($this->hasToolbarBlock()) {
            $this->addButton($alias, $config);

            return $this;
        }

        $childName = $alias . '_button';

        $this->setChild($childName, $this->getLayout()->createBlock(Button::class)->addData($config));
        $this->additionalButtons[$alias] = $childName;

        return $this;
    }

    /**
     * Remove additional button
     *
     * @param string $alias
     *
     * @return $this
     */
    public function removeAdditionalButton($alias)
    {
        if (!isset($this->additionalButtons[$alias])) {
            return $this;
        }

        $this->unsetChild($this->additionalButtons[$alias]);
        unset($this->additionalButtons[$alias]);

        return $this;
    }

    /**
     * @return string
     */
    public function getTabsHtml()
    {
        return $this->getChildHtml('tabs');
    }

    /**
     * @return Phrase|string
     */
    public function getHeader()
    {
        if ($this->getCategoryId()) {
            return $this->getCategoryName();
        }

        $parentId = (int)$this->getRequest()->getParam('parent');

        return $parentId && $parentId !== Category::TREE_ROOT_ID
            ? __('New Child Category')
            : __('New Root Category');
    }

    /**
     * @param array $args
     *
     * @return string
     */
    public function getDeleteUrl(array $args = [])
    {
        return $this->getUrl('smcstylus_blog/category/delete', $args + ['_current' => true]);
    }

    /**
     * Where the form asks for the category's path after a tree move.
     *
     * @param array $args
     *
     * @return string
     */
    public function getRefreshPathUrl(array $args = [])
    {
        return $this->getUrl('smcstylus_blog/category/refreshPath', $args + ['_current' => true]);
    }

    /**
     * Get parent Blog Category id
     *
     * @return int
     */
    public function getParentCategoryId()
    {
        return (int) $this->templateContext->getRequest()->getParam('parent');
    }

    /**
     * Get Blog Category  id
     *
     * @return int
     */
    public function getCategoryId()
    {
        return (int) $this->templateContext->getRequest()->getParam('id');
    }

    /**
     * @param int $buttonId
     * @param array $data
     *
     * @throws LocalizedException
     */
    public function addButton($buttonId, array $data)
    {
        $childBlockId = $buttonId . '_button';
        $button = $this->getButtonChildBlock($childBlockId)->setData($data);

        // The page toolbar owns the button when the layout provides one.
        $toolbar = $this->getLayout()->getBlock('page.actions.toolbar');

        if ($toolbar) {
            $toolbar->setChild($childBlockId, $button);

            return;
        }

        $this->setChild($childBlockId, $button);
    }

    /**
     * @return bool
     * @throws LocalizedException
     */
    public function hasToolbarBlock()
    {
        return $this->getLayout()->isBlock('page.actions.toolbar');
    }

    /**
     * @param int $childId
     * @param null $blockClassName
     *
     * @return BlockInterface
     * @throws LocalizedException
     */
    public function getButtonChildBlock($childId, $blockClassName = null)
    {
        $blockClassName = $blockClassName ?? Button::class;

        return $this->getLayout()->createBlock(
            $blockClassName,
            $this->getNameInLayout() . '-' . $childId
        );
    }

    /**
     * @return string
     */
    public function getPostsJson()
    {
        $posts = $this->getCategory()->getPostsPosition();

        return $posts ? $this->jsonEncoder->encode($posts) : '{}';
    }
}
