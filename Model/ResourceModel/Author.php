<?php
/**
 * SMCstylus_Blog – Resource: the author table.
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
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Helper\Data;

class Author extends AbstractDb
{
    /**
     * @var Data
     */
    private $helperData;

    /**
     * @var DateTime
     */
    private $dateTime;

    public function __construct(Context $context, Data $helperData, DateTime $dateTime)
    {
        $this->helperData = $helperData;
        $this->dateTime = $dateTime;
        parent::__construct($context);
    }

    protected function _construct()
    {
        $this->_init('smcstylus_blog_author', 'user_id');
    }

    /**
     * An author's URL key is the one given, or else made from their name -
     * unique either way. An existing author's update time is stamped; a new
     * one's creation time is the column's default.
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $object->setUrlKey(
            $this->helperData->generateUrlKey($this, $object, $object->getUrlKey() ?: $object->getName())
        );

        if (!$object->isObjectNew()) {
            $object->setUpdatedAt($this->dateTime->gmtDate());
        }

        return $this;
    }

    /**
     * The ids of the posts that name this author.
     */
    public function getPostIds(\SMCstylus\Blog\Model\Author $author)
    {
        $connection = $this->getConnection();

        return $connection->fetchCol(
            $connection->select()
                ->from($this->getTable('smcstylus_blog_post'), 'post_id')
                ->where('author_id = ?', (int)$author->getId())
        );
    }
}
