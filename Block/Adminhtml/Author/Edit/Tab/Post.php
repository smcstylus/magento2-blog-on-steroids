<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Post.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Author\Edit\Tab;

use SMCstylus\Blog\Block\Adminhtml\AbstractPostGridTab;
use SMCstylus\Blog\Model\Author;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;

/**
 * Class Post
 * @package SMCstylus\Blog\Block\Adminhtml\Author\Edit\Tab
 */
class Post extends AbstractPostGridTab
{
    /**
     * The author whose posts are listed.
     *
     * @return Author
     */
    public function getAuthor()
    {
        return $this->coreRegistry->registry('smcstylus_blog_author');
    }

    /**
     * Everything this author has written.
     *
     * @return Collection
     */
    protected function _prepareCollection()
    {
        $this->setCollection(
            $this->postCollectionFactory->create()
                ->addFieldToFilter('author_id', $this->getAuthor()->getId())
        );

        return parent::_prepareCollection();
    }

    /**
     * This grid reports rather than chooses, so it shows when each post went
     * out instead of a checkbox and a position.
     *
     * @return $this
     */
    protected function _prepareColumns()
    {
        $this->addPostIdColumn();
        $this->addPostNameColumn();

        $this->addColumn('publish_date', [
            'header'           => __('Published'),
            'index'            => 'publish_date',
            'header_css_class' => 'col-name',
            'column_css_class' => 'col-name'
        ]);

        return $this;
    }

    /**
     * Rows lead to the post itself, since this grid is a way in rather than a
     * selection.
     *
     * @param mixed $item
     *
     * @return string
     */
    public function getRowUrl($item)
    {
        return $this->getUrl('smcstylus_blog/post/edit', ['id' => $item->getId()]);
    }

    /**
     * @return string
     */
    public function getGridUrl()
    {
        return $this->getUrl('*/*/postsgrid', ['id' => $this->getAuthor()->getId()]);
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    public function getTabLabel()
    {
        return __('Posts');
    }

    /**
     * @return string
     */
    protected function tabRoute(): string
    {
        return 'smcstylus_blog/author/posts';
    }
}
