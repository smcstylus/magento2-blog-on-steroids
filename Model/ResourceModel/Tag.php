<?php
/**
 * SMCstylus_Blog – Model: Resource model for Tag.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use SMCstylus\Blog\Model\ResourceModel\AbstractBlogResource;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Helper\Data;

/**
 * Class Tag
 * @package SMCstylus\Blog\Model\ResourceModel
 */
class Tag extends AbstractBlogResource
{
    /**
     * Date model
     *
     * @var DateTime
     */
    public $date;

    /**
     * Event Manager
     *
     * @var ManagerInterface
     */
    public $eventManager;

    /**
     * Post relation model
     *
     * @var string
     */
    public $tagPostTable;

    /**
     * @var Data
     */
    public $helperData;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * Tag constructor.
     *
     * @param Context $context
     * @param ManagerInterface $eventManager
     * @param DateTime $date
     * @param RequestInterface $request
     * @param Data $helperData
     */
    public function __construct(
        Context $context,
        ManagerInterface $eventManager,
        DateTime $date,
        RequestInterface $request,
        Data $helperData
    ) {
        $this->helperData = $helperData;
        $this->date = $date;
        $this->eventManager = $eventManager;
        $this->request = $request;

        parent::__construct($context);
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('smcstylus_blog_tag', 'tag_id');

        // The link tables, read by the importers and widgets as well.
        $this->tagPostTable = $this->getTable('smcstylus_blog_post_tag');
    }

    /**
     * @inheritdoc
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $name = trim((string)$object->getName());
        if ($name === '') {
            throw new LocalizedException(__('Tag name cannot be empty.'));
        }
        $object->setName($name);
        if ($object->hasData('url_key')) {
            $object->setUrlKey(trim((string)$object->getUrlKey()));
        }

        $object->setUpdatedAt($this->date->date());
        if ($object->isObjectNew()) {
            $object->setCreatedAt($this->date->date());
        }

        if (is_array($object->getStoreIds())) {
            $object->setStoreIds(implode(',', $object->getStoreIds()));
        }

        $object->setUrlKey(
            $this->helperData->generateUrlKey($this, $object, $object->getUrlKey() ?: $object->getName())
        );

        return parent::_beforeSave($object);
    }

    /**
     * @inheritdoc
     */
    protected function _afterSave(AbstractModel $object)
    {
        $this->savePostLinks($object, $this->tagPostTable);

        return parent::_afterSave($object);
    }

    /**
     * @param \SMCstylus\Blog\Model\Tag $tag
     *
     * @return array
     */
    public function getPostsPosition(\SMCstylus\Blog\Model\Tag $record)
    {
        return $this->postsPositionFor($this->tagPostTable, $record->getId());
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
