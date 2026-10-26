<?php
/**
 * SMCstylus_Blog – Model: Resource model for Comment.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use SMCstylus\Blog\Model\ResourceModel\AbstractBlogResource;

/**
 * Class Comment
 * @package SMCstylus\Blog\Model\ResourceModel
 */
class Comment extends AbstractBlogResource
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('smcstylus_blog_comment', 'comment_id');
    }

    /**
     * @param AbstractModel $object
     *
     * @return $this
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $this->joinArrayField($object, 'store_ids');

        return $this;
    }


    /**
     * @param $importType
     *
     * @throws LocalizedException
     */
    public function deleteImportItems($importType)
    {
        $adapter = $this->getConnection();
        $adapter->delete($this->getMainTable(), $adapter->quoteInto('`import_source` LIKE ?', $importType . '%'));
    }
}
