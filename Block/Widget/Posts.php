<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Posts.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Widget;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Widget\Block\BlockInterface;
use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;

/**
 * Class Posts
 * @package SMCstylus\Blog\Block\Widget
 */
class Posts extends Frontend implements BlockInterface
{
    /**
     * @var string
     */
    protected $_template = "widget/posts.phtml";

    /**
     * @return Collection
     * @throws NoSuchEntityException
     */
    public function getCollection()
    {
        if ($this->getData('show_type') === 'category') {
            // The category's published posts in its own order, as its page
            // shows them; this listed disabled and unpublished ones too. A
            // category since deleted matches nothing.
            $collection = $this->helperData->getPostCollection(Data::TYPE_CATEGORY, (int)$this->getData('category_id'));
        } else {
            $collection = $this->helperData->getPostList();
        }

        return $collection->setPageSize((int)$this->getData('post_count') ?: 5);
    }

    /**
     * @return Data
     */
    public function getHelperData()
    {
        return $this->helperData;
    }

    /**
     * @return mixed
     */
    public function getTitle()
    {
        return $this->getData('title');
    }

    /**
     * @param $code
     *
     * @return string
     */
    public function getBlogUrl($code)
    {
        return $this->helperData->getBlogUrl($code);
    }
}
