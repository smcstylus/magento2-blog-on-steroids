<?php
/**
 * SMCstylus_Blog – Model: Resource model for Collection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel\Category;

use Magento\Eav\Model\Entity\Attribute;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DB\Select;
use SMCstylus\Blog\Model\ResourceModel\AbstractBlogCollection;
use SMCstylus\Blog\Api\Data\SearchResult\CategorySearchResultInterface;
use SMCstylus\Blog\Model\Category;
use SMCstylus\Blog\Model\ResourceModel\Category as CategoryResourceModel;

/**
 * Class Collection
 * @package SMCstylus\Blog\Model\ResourceModel\Category
 */
class Collection extends AbstractBlogCollection implements CategorySearchResultInterface
{
    /**
     * ID Field Name
     *
     * @var string
     */
    protected $_idFieldName = 'category_id';

    /**
     * Event prefix
     *
     * @var string
     */
    protected $_eventPrefix = 'smcstylus_blog_category_collection';

    /**
     * Event object
     *
     * @var string
     */
    protected $_eventObject = 'category_collection';

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Category::class, CategoryResourceModel::class);
    }

    /**
     * @param Attribute|string $field
     * @param null $condition
     *
     * @return AbstractDb|AbstractCollection
     */
    public function addAttributeToFilter($field, $condition = null)
    {
        return $this->addFieldToFilter($field, $condition);
    }

    /**
     * @inheritdoc
     */
    public function addFieldToFilter($field, $condition = null)
    {
        // Admin grids and mass actions speak Magento's `entity_id`; this table
        // names its key after the entity. Only this collection makes that swap;
        // elsewhere `entity_id` may be a product, as in the post-product links.
        $aliases = ['entity_id' => 'category_id'];

        return parent::addFieldToFilter($aliases[$field] ?? $field, $condition);
    }

    /**
     * @return $this
     */
    public function setProductStoreId()
    {
        return $this;
    }

    /**
     * @return $this
     */
    public function setLoadProductCount()
    {
        return $this;
    }

    /**
     * @return $this
     */
    public function setStoreId()
    {
        return $this;
    }

    /**
     * @param string $attribute
     * @param bool $joinType
     *
     * @return $this
     */
    public function addAttributeToSelect($attribute, $joinType = false)
    {
        return $this;
    }



}
