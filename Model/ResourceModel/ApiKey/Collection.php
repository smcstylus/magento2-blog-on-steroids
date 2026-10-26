<?php
/**
 * SMCstylus_Blog – Collection: REST API keys.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel\ApiKey;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\Blog\Model\ApiKey as ApiKeyModel;
use SMCstylus\Blog\Model\ResourceModel\ApiKey as ApiKeyResource;

/**
 * Class Collection
 * @package SMCstylus\Blog\Model\ResourceModel\ApiKey
 */
class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'key_id';

    /**
     * @return void
     */
    protected function _construct()
    {
        $this->_init(ApiKeyModel::class, ApiKeyResource::class);
    }

    /**
     * Newest first, which is the order the screen wants.
     *
     * @return $this
     */
    public function newestFirst()
    {
        $this->getSelect()->order('key_id DESC');

        return $this;
    }
}
