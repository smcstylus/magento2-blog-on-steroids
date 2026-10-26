<?php
/**
 * SMCstylus_Blog – Model: Resource model for PostHistory.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use SMCstylus\Blog\Model\ResourceModel\AbstractBlogResource;
use SMCstylus\Blog\Helper\Data;

/**
 * Class PostLike
 * @package SMCstylus\Blog\Model\ResourceModel
 */
class PostHistory extends AbstractBlogResource
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('smcstylus_blog_post_history', 'history_id');
    }

    /**
     * @param AbstractModel $object
     *
     * @return AbstractDb
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $this->joinArrayField($object, 'store_ids');

        // The form submits the plural name; the column is singular.
        foreach (['categories_ids' => 'category_ids', 'topics_ids' => 'topic_ids', 'tags_ids' => 'tag_ids'] as $submitted => $column) {
            $this->joinArrayField($object, $submitted, $column);
        }

        $products = $object->getData('products_data');

        if (is_array($products)) {
            foreach ($products as $key => $product) {
                $products[$key]['position'] = $product['position'] ?: '0';
            }

            $object->setData('product_ids', Data::jsonEncode($products));
        }

        return parent::_beforeSave($object);
    }

    /**
     * {@inheritdoc}
     */
    protected function _afterLoad(AbstractModel $object)
    {
        // Back the other way, so the form reads the lists it submitted.
        foreach (['categories_ids' => 'category_ids', 'topics_ids' => 'topic_ids', 'tags_ids' => 'tag_ids'] as $submitted => $column) {
            $object->setData($submitted, explode(',', (string)$object->getData($column)));
        }

        return parent::_afterLoad($object);
    }
}
