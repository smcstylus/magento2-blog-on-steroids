<?php
/**
 * SMCstylus_Blog – Block: shared base for choosing a record's posts.
 *
 * Categories, tags and topics each own a set of posts with an order, and each
 * had its own copy of the grid that maintains it: a checkbox column seeded
 * from the current selection, an editable position column, a filter that can
 * narrow to the chosen posts, and the join that reads the existing positions.
 *
 * All of that lives here. A subclass says which record it is editing, which
 * link table holds the relationship, which column points back at the record,
 * and under which key the form submits the selection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml;

use Magento\Backend\Block\Widget\Grid\Column;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;

/**
 * Class AbstractPostSelectionTab
 * @package SMCstylus\Blog\Block\Adminhtml
 */
abstract class AbstractPostSelectionTab extends AbstractPostGridTab
{
    /**
     * The record whose posts are being chosen.
     *
     * @return mixed
     */
    abstract protected function selectionOwner();

    /**
     * The table holding the record-to-post relationship.
     *
     * @return string
     */
    abstract protected function linkTable(): string;

    /**
     * The column in that table pointing back at the record.
     *
     * @return string
     */
    abstract protected function linkColumn(): string;

    /**
     * The request key the form submits the chosen posts under.
     *
     * @return string
     */
    abstract protected function submittedSelectionKey(): string;

    /**
     * @return void
     */
    public function _construct()
    {
        parent::_construct();

        // An existing record opens showing what it already has; a new one has
        // nothing to show yet, so it opens on the full list.
        if ($this->selectionOwner()->getId()) {
            $this->setDefaultFilter(['in_posts' => 1]);
        }
    }

    /**
     * Posts, carrying the position each one already holds for this record.
     *
     * @return Collection
     */
    protected function _prepareCollection()
    {
        $collection = $this->postCollectionFactory->create();
        $recordId = (int)$this->getRequest()->getParam('id', 0);

        $collection->getSelect()->joinLeft(
            ['related' => $collection->getTable($this->linkTable())],
            'related.post_id=main_table.post_id AND related.' . $this->linkColumn() . '=' . $recordId,
            ['position']
        );
        $collection->addFilterToMap('post_id', 'main_table.post_id');

        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * @return $this
     */
    protected function _prepareColumns()
    {
        $this->addColumn('in_posts', [
            'header_css_class' => 'a-center',
            'type'             => 'checkbox',
            'name'             => 'in_post',
            'values'           => $this->_getSelectedPosts(),
            'align'            => 'center',
            'index'            => 'post_id'
        ]);

        $this->addPostIdColumn();
        $this->addPostNameColumn();

        $this->addColumn('position', [
            'header'         => __('Position'),
            'name'           => 'position',
            'width'          => 60,
            'type'           => 'number',
            'validate_class' => 'validate-number',
            'index'          => 'position',
            'editable'       => true
        ]);

        return $this;
    }

    /**
     * The chosen post ids: what the form submitted, or what the record already
     * holds when the form has not been submitted.
     *
     * @return array
     */
    protected function _getSelectedPosts()
    {
        $submitted = $this->getRequest()->getPost($this->submittedSelectionKey(), null);

        if (is_array($submitted)) {
            return $submitted;
        }

        return array_keys($this->selectionOwner()->getPostsPosition());
    }

    /**
     * The current selection as the grid wants it: post id => position.
     *
     * @return array
     */
    public function getSelectedPosts()
    {
        $selected = $this->selectionOwner()->getPostsPosition();

        if (!is_array($selected)) {
            return [];
        }

        foreach ($selected as $postId => $position) {
            $selected[$postId] = ['position' => $position];
        }

        return $selected;
    }

    /**
     * @param Column $column
     *
     * @return $this
     */
    protected function _addColumnFilterToCollection($column)
    {
        if ($column->getId() !== 'in_posts') {
            parent::_addColumnFilterToCollection($column);

            return $this;
        }

        $postIds = $this->_getSelectedPosts();
        if (empty($postIds)) {
            $postIds = 0;
        }

        if ($column->getFilter()->getValue()) {
            $this->getCollection()->addFieldToFilter('main_table.post_id', ['in' => $postIds]);
        } elseif ($postIds) {
            $this->getCollection()->addFieldToFilter('main_table.post_id', ['nin' => $postIds]);
        }

        return $this;
    }

    /**
     * @param mixed $item
     *
     * @return string
     */
    public function getRowUrl($item)
    {
        return '#';
    }

    /**
     * @return string
     */
    public function getGridUrl()
    {
        return $this->getUrl('*/*/postsGrid', ['id' => $this->selectionOwner()->getId()]);
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    public function getTabLabel()
    {
        return __('Posts (%1)', count((array)$this->selectionOwner()->getPostsPosition()));
    }
}
