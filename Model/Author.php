<?php
/**
 * SMCstylus_Blog – Model: Data model for Author.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model;

use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Concern\CacheIdentity;

/**
 * Class Author
 * @package SMCstylus\Blog\Model
 */
class Author extends AbstractModel
{
    use CacheIdentity;

    const CACHE_TAG = 'smcstylus_blog_author';

    /**
     * @var Data
     */
    protected $helperData;

    public function __construct(
        Context $context,
        Registry $registry,
        Data $helperData,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->helperData = $helperData;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    protected function _construct()
    {
        $this->_init(ResourceModel\Author::class);
    }

    /**
     * The first author going by that display name; an empty one if none does.
     */
    public function getAuthorByName($name)
    {
        return $this->getCollection()->addFieldToFilter('name', $name)->getFirstItem();
    }

    public function getUrl()
    {
        return $this->helperData->getBlogUrl($this, Data::TYPE_AUTHOR);
    }

    /**
     * Whether any post names this author.
     */
    public function hasPost()
    {
        try {
            return (bool)$this->_getResource()->getPostIds($this);
        } catch (LocalizedException $e) {
            return false;
        }
    }
}
