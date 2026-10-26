<?php
/**
 * SMCstylus_Blog – Block: shared base for the admin post grid tabs.
 *
 * Four edit screens show a grid of posts in a tab: authors list the posts they
 * wrote, while categories, tags and topics choose which posts belong to them.
 * This base owns what all four share - the dependencies, the grid defaults,
 * the two columns every one of them shows, and the tab plumbing Magento asks
 * for. `AbstractPostSelectionTab` builds the choosing behaviour on top.
 *
 * The dependencies are assigned before `parent::__construct()` deliberately:
 * Magento's block constructor calls `_construct()`, which reads the record out
 * of the registry, so the registry has to be in place first.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Helper\Data;
use Magento\Framework\Registry;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * Class AbstractPostGridTab
 * @package SMCstylus\Blog\Block\Adminhtml
 */
abstract class AbstractPostGridTab extends Extended implements TabInterface
{
    /**
     * Post Collection Factory
     *
     * @var CollectionFactory
     */
    public $postCollectionFactory;

    /**
     * Core registry
     *
     * @var Registry
     */
    public $coreRegistry;

    /**
     * Post Factory
     *
     * @var PostFactory
     */
    public $postFactory;

    /**
     * AbstractPostGridTab constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param Data $backendHelper
     * @param PostFactory $postFactory
     * @param CollectionFactory $postCollectionFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        Data $backendHelper,
        PostFactory $postFactory,
        CollectionFactory $postCollectionFactory,
        array $data = []
    ) {
        $this->postFactory = $postFactory;
        $this->postCollectionFactory = $postCollectionFactory;
        $this->coreRegistry = $coreRegistry;

        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * @return void
     */
    public function _construct()
    {
        parent::_construct();

        $this->setId('post_grid');
        $this->setDefaultSort('position');
        $this->setDefaultDir('ASC');
        $this->setUseAjax(true);
    }

    /**
     * The post id column, shown by every one of these grids.
     *
     * @return void
     */
    protected function addPostIdColumn()
    {
        $this->addColumn('post_id', [
            'header'           => __('ID'),
            'sortable'         => true,
            'index'            => 'post_id',
            'type'             => 'number',
            'header_css_class' => 'col-id',
            'column_css_class' => 'col-id'
        ]);
    }

    /**
     * The post name column, shown by every one of these grids.
     *
     * @return void
     */
    protected function addPostNameColumn()
    {
        $this->addColumn('title', [
            'header'           => __('Name'),
            'index'            => 'name',
            'header_css_class' => 'col-name',
            'column_css_class' => 'col-name'
        ]);
    }

    /**
     * The admin route this tab loads itself from.
     *
     * @return string
     */
    abstract protected function tabRoute(): string;

    /**
     * @return string
     */
    public function getTabUrl()
    {
        return $this->getUrl($this->tabRoute(), ['_current' => true]);
    }

    /**
     * @return string
     */
    public function getTabClass()
    {
        return 'ajax only';
    }

    /**
     * @return mixed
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
     * @return bool
     */
    public function isHidden()
    {
        return false;
    }
}
