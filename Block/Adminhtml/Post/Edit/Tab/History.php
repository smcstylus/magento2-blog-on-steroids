<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for History.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab;

use Exception;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Helper\Data;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Registry;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History\Action;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History\Author;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History\Categories;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History\Store;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History\Tags;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History\Topics;
use SMCstylus\Blog\Model\AuthorFactory;
use SMCstylus\Blog\Model\ResourceModel\PostHistory\Collection;
use SMCstylus\Blog\Model\Tag;

/**
 * Class Product
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab
 */
class History extends Extended implements TabInterface
{

    /**
     * @var Registry
     */
    public $coreRegistry;

    /**
     * @var Collection
     */
    protected $historyCollection;

    /**
     * @var \SMCstylus\Blog\Helper\Data
     */
    protected $_helperData;

    /**
     * Product constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param Data $backendHelper
     * @param Collection $historyCollection
     * @param \SMCstylus\Blog\Helper\Data $_helperData
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        Data $backendHelper,
        Collection $historyCollection,
        \SMCstylus\Blog\Helper\Data $_helperData,
        array $data = []
    ) {
        $this->coreRegistry      = $coreRegistry;
        $this->historyCollection = $historyCollection;
        $this->_helperData       = $_helperData;

        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * Set grid params
     * @throws FileSystemException
     */
    public function _construct()
    {
        parent::_construct();

        // Newest revision first. Filters are not remembered between posts,
        // which is Magento's default for a grid and so left alone.
        $this->setId('history_id');
        $this->setDefaultSort('history_id');
        $this->setDefaultDir('DESC');
        $this->setUseAjax(true);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareCollection()
    {
        $this->setCollection(
            $this->historyCollection->addFieldToFilter(
                'post_id',
                $this->getRequest()->getParam('id', 0)
            )
        );

        return parent::_prepareCollection();
    }

    /**
     * @return $this
     * @throws Exception
     */
    protected function _prepareColumns()
    {
        $this->addColumn('history_id', [
            'header'           => __('ID'),
            'sortable'         => true,
            'index'            => 'history_id',
            'type'             => 'number',
            'header_css_class' => 'col-id',
            'column_css_class' => 'col-id'
        ]);
        $this->addColumn('name', [
            'header'           => __('Name'),
            'index'            => 'name',
            'header_css_class' => 'col-name',
            'column_css_class' => 'col-name'
        ]);
        $this->addColumn('short_description', [
            'header'           => __('Short Description'),
            'index'            => 'short_description',
            'header_css_class' => 'col-short-description',
            'column_css_class' => 'col-short-description'
        ]);
        $this->addColumn('store_ids', [
            'header'           => __('Store View'),
            'index'            => 'store_ids',
            'renderer'         => Store::class,
            'filter'           => false,
            'header_css_class' => 'col-store-ids',
            'column_css_class' => 'col-store-ids'
        ]);
        // A revision stores its relationships as comma-separated ids, and each
        // of these columns is the same column with a different renderer
        // turning those ids back into names.
        $taxonomies = [
            'category_ids' => [__('Categories'), Categories::class],
            'topic_ids'    => [__('Topics'), Topics::class],
            'tag_ids'      => [__('Tags'), Tags::class]
        ];

        foreach ($taxonomies as $index => [$header, $renderer]) {
            $cssClass = 'col-' . str_replace('_', '-', $index);

            $this->addColumn($index, [
                'header'           => $header,
                'index'            => $index,
                'filter'           => false,
                'renderer'         => $renderer,
                'header_css_class' => $cssClass,
                'column_css_class' => $cssClass
            ]);
        }
        $this->addColumn('modifier_id', [
            'header'                    => __('Modified by'),
            'index'                     => 'modifier_id',
            'type'                      => 'options',
            'options'                   => $this->_getModifierOptions(),
            'renderer'                  => Author::class,
            'filter_condition_callback' => [$this, '_filterByModifierId'],
            'header_css_class'          => 'col-modifier-id',
            'column_css_class'          => 'col-modifier-id'
        ]);
        $this->addColumn('updated_at', [
            'header'                    => __('Modified At'),
            'index'                     => 'updated_at',
            'header_css_class'          => 'col-updated-at',
            'column_css_class'          => 'col-updated-at',
            'type'                      => 'datetime',
            'filter_condition_callback' => [$this, '_filterByUpdatedAt'],
        ]);
        $this->addColumn(
            'action',
            [
                'header'           => __('Action'),
                'index'            => 'template_id',
                'sortable'         => false,
                'filter'           => false,
                'no_link'          => true,
                'renderer'         => Action::class,
                'header_css_class' => 'col-actions',
                'column_css_class' => 'col-actions'
            ]
        );

        return $this;
    }

    /**
     * @param Tag|Object $item
     *
     * @return string
     */
    public function getRowUrl($item)
    {
        return '#';
    }

    /**
     * get grid url
     *
     * @return string
     */
    public function getGridUrl()
    {
        return $this->getUrl('*/*/historyGrid', ['id' => $this->getPost()->getId()]);
    }

    /**
     * @return \SMCstylus\Blog\Model\Post
     */
    public function getPost()
    {
        return $this->coreRegistry->registry('smcstylus_blog_post');
    }

    /**
     * @return string
     */
    public function getTabLabel()
    {
        return __('Edit History');
    }

    /**
     * @return bool
     */
    public function isHidden()
    {
        return false;
    }

    /**
     * @return string
     */
    public function getTabTitle()
    {
        return $this->getTabLabel();
    }

    /**
     * @return bool
     */
    public function canShowTab()
    {
        return true;
    }

    /**
     * @return string
     */
    public function getTabUrl()
    {
        return $this->getUrl('smcstylus_blog/post/history', ['_current' => true]);
    }

    /**
     * @return string
     */
    public function getTabClass()
    {
        return 'ajax only';
    }

    /**
     * Get Modifiers as Author of Post
     *
     * @return array
     */
    private function _getModifierOptions()
    {
        $authors = $this->_helperData->getFactoryByType('author')->create()
            ->getCollection()
            ->addFieldToSelect(['user_id', 'name']);

        $options = [];
        foreach ($authors as $author) {
            $options[$author->getUserId()] = $author->getName();
        }

        return $options;
    }

    /**
     * @param Collection $collection
     * @param \Magento\Backend\Block\Widget\Grid\Column\Extended $column
     *
     * @return $this
     */
    public function _filterByModifierId(
        Collection $collection,
        \Magento\Backend\Block\Widget\Grid\Column\Extended $column
    ) {
        $value = $column->getFilter()->getValue();

        if ($value) {
            $collection->addFieldToFilter('modifier_id', $value);
        }

        return $this;
    }

    /**
     * @param Collection $collection
     * @param \Magento\Backend\Block\Widget\Grid\Column\Extended $column
     *
     * @return $this
     */
    public function _filterByUpdatedAt(
        Collection $collection,
        \Magento\Backend\Block\Widget\Grid\Column\Extended $column
    ) {
        $value = $column->getFilter()->getValue();

        if (!$value) {
            return $this;
        }

        $range = [];
        if (!empty($value['from'])) {
            $range['from'] = $value['from'];
        }
        if (!empty($value['to'])) {
            $range['to'] = $value['to'];
        }

        // An entirely empty range still filters, as it always has, so the grid
        // reports nothing rather than everything.
        $collection->addFieldToFilter('updated_at', $range ?: ['to' => '']);

        return $this;
    }
}
