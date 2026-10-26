<?php
/**
 * SMCstylus_Blog – Model: Data model for AbstractImport.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Import;

use Exception;
use Magento\Backend\Model\Auth\Session;
use Magento\Customer\Model\CustomerFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;
use Magento\User\Model\UserFactory;
use SMCstylus\Blog\Helper\Data as HelperData;
use SMCstylus\Blog\Helper\Image as HelperImage;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Model\CommentFactory;
use SMCstylus\Blog\Model\Config\Source\Import\Type;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\TagFactory;
use SMCstylus\Blog\Model\TopicFactory;
use SMCstylus\Blog\Model\AuthorFactory;

/**
 * Class AbstractImport
 * @package SMCstylus\Blog\Model\Import
 */
abstract class AbstractImport extends AbstractModel
{
    /** @var array<string, string[]> what the records read from the other system were carrying */
    protected array $flaggedContent = [];

    /** @var ContentScan|null */
    private $scanner = null;

    /**
     * Sanitize a database identifier (table prefix, column name).
     * Strips everything except alphanumeric chars and underscores.
     */
    protected function sanitizeIdentifier(string $identifier): string
    {
        return preg_replace('/[^a-zA-Z0-9_]/', '', $identifier);
    }

    /**
     * Escape a value for use in a mysqli query string.
     *
     * @param \mysqli $connection
     * @param mixed   $value
     *
     * @return string
     */
    protected function escVal($connection, $value): string
    {
        return mysqli_real_escape_string($connection, (string)$value);
    }

    /**
     * @var DateTime
     */
    public $date;

    /**
     * @var Type
     */
    public $importType;

    /**
     * @var HelperData
     */
    public $helperData;

    /**
     * @var PostFactory
     */
    protected $_postFactory;

    /**
     * @var TagFactory
     */
    protected $_tagFactory;

    /**
     * @var CategoryFactory
     */
    protected $_categoryFactory;

    /**
     * @var TopicFactory
     */
    protected $_topicFactory;

    /**
     * @var CommentFactory
     */
    protected $_commentFactory;

    /**
     * @var UserFactory
     */
    protected $_userFactory;

    /**
     * @var CustomerFactory
     */
    protected $_customerFactory;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;

    /**
     * @var HelperImage
     */
    protected $_helperImage;

    /**
     * @var ObjectManagerInterface
     */
    protected $_objectManager;

    /**
     * @var ResourceConnection
     */
    protected $_resourceConnection;

    /**
     * @var Session
     */
    protected $_authSession;

    /**
     * Error Count Statistic
     * @var int
     */
    protected $_errorCount = 0;

    /**
     * Success Count Statistic
     * @var int
     */
    protected $_successCount = 0;

    /**
     * @var bool
     */
    protected $_hasData = false;

    /**
     * @var array
     */
    protected $_type;

    /**
     * @var AuthorFactory
     */
    protected $authorFactory;

    /**
     * AbstractImport constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param PostFactory $postFactory
     * @param TagFactory $tagFactory
     * @param CategoryFactory $categoryFactory
     * @param TopicFactory $topicFactory
     * @param CommentFactory $commentFactory
     * @param AuthorFactory $authorFactory
     * @param UserFactory $userFactory
     * @param CustomerFactory $customerFactory
     * @param ObjectManagerInterface $objectManager
     * @param Session $authSession
     * @param ResourceConnection $resourceConnection
     * @param DateTime $date
     * @param Type $importType
     * @param HelperData $helperData
     * @param StoreManagerInterface $storeManager
     * @param HelperImage $helperImage
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        PostFactory $postFactory,
        TagFactory $tagFactory,
        CategoryFactory $categoryFactory,
        TopicFactory $topicFactory,
        CommentFactory $commentFactory,
        AuthorFactory $authorFactory,
        UserFactory $userFactory,
        CustomerFactory $customerFactory,
        ObjectManagerInterface $objectManager,
        Session $authSession,
        ResourceConnection $resourceConnection,
        DateTime $date,
        Type $importType,
        HelperData $helperData,
        StoreManagerInterface $storeManager,
        HelperImage $helperImage,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->date                = $date;
        $this->importType          = $importType;
        $this->helperData          = $helperData;
        $this->_postFactory        = $postFactory;
        $this->_tagFactory         = $tagFactory;
        $this->_categoryFactory    = $categoryFactory;
        $this->_topicFactory       = $topicFactory;
        $this->_commentFactory     = $commentFactory;
        $this->_userFactory        = $userFactory;
        $this->_customerFactory    = $customerFactory;
        $this->_objectManager      = $objectManager;
        $this->_resourceConnection = $resourceConnection;
        $this->_authSession        = $authSession;
        $this->_storeManager       = $storeManager;
        $this->_helperImage        = $helperImage;
        $this->authorFactory       = $authorFactory;

        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Magento calls this from the constructor above, so the map of known
     * import types is ready before anything can read it. It lives here rather
     * than among the assignments so that the constructor does nothing but
     * accept what it is given.
     *
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();

        $this->_type = $this->_getImportType();
    }

    /**
     * Import Post Function
     *
     * @param array $data
     * @param null $connection
     *
     * @return mixed
     */
    abstract protected function _importPosts($data, $connection);

    /**
     * Import Tag Function
     *
     * @param array $data
     * @param null $connection
     *
     * @return mixed
     */
    abstract protected function _importTags($data, $connection);

    /**
     * Import Category Function
     *
     * @param array $data
     * @param null $connection
     *
     * @return mixed
     */
    abstract protected function _importCategories($data, $connection);

    /**
     * Import Comment Function
     *
     * @param array $data
     * @param null $connection
     *
     * @return mixed
     */
    abstract protected function _importComments($data, $connection);

    /**
     * Import Author Function
     *
     * @param array $data
     * @param null $connection
     *
     * @return mixed
     */
    abstract protected function _importAuthors($data, $connection);

    /**
     * Get import statistics
     *
     * @param string $type
     * @param int $successCount
     * @param int $errorCount
     * @param bool $hasData
     *
     * @return array
     */
    protected function _getStatistics($type, $successCount, $errorCount, $hasData)
    {
        return [
            'type'          => $type,
            'success_count' => $successCount,
            'error_count'   => $errorCount,
            'has_data'      => $hasData
        ];
    }

    /**
     * Reset statistic record
     */
    protected function _resetRecords()
    {
        $this->_errorCount   = 0;
        $this->_successCount = 0;
        $this->_hasData      = false;
    }


    /**
     * Get import types
     *
     * @return array
     */
    protected function _getImportType()
    {
        // Keyed by itself, so a subclass can say `$this->_type['wordpress']` and
        // be told off by PHP if it names a source that is not offered.
        $values = array_column($this->importType->toOptionArray(), 'value');

        return array_combine($values, $values);
    }

    /**
     * Saves each record read from the other system, as new or over one this
     * blog already holds.
     *
     * A record imported before is updated in place when its URL key is taken
     * or updates were allowed; otherwise the earlier copy is let go of its
     * import mark and the record arrives as new. A record never imported is
     * written over the one holding its URL key only for "update" with updates
     * allowed. Each importer wrote this decision out for every kind of record
     * it brings - thirteen copies - and the post copies let an update's error
     * end the whole import instead of counting it.
     *
     * @param array $items as read, each with `is_imported` and `is_duplicated_url`
     * @param callable $add given the item; saves it as new through $model
     * @param callable $update given the item and the id to write over
     * @param callable|null $updatable given the item; false keeps it from
     *                                 being written over anything
     * @return array the items added, by their new id
     */
    protected function importItems(
        array $items,
        array $data,
        AbstractModel $model,
        callable $add,
        callable $update,
        ?callable $updatable = null
    ): array {
        $updatesAllowed = (string)($data['expand_behaviour'] ?? '') === '1';
        $added = [];

        foreach ($items as $item) {
            $imported = (int)$item['is_imported'];
            $holder = (int)$item['is_duplicated_url'];
            $mayUpdate = $updatable === null || $updatable($item);
            $this->_hasData = true;

            try {
                if ($imported && ($holder || $updatesAllowed) && $mayUpdate) {
                    $update($item, $imported);
                } elseif (!$imported && $holder && $updatesAllowed && $data['behaviour'] === 'update' && $mayUpdate) {
                    $update($item, $holder);
                } else {
                    if ($imported) {
                        $model->load($imported)->setImportSource('')->save();
                    }
                    $add($item);
                    $added[$model->getId()] = $item;
                }
                $this->_successCount++;
            } catch (Exception $e) {
                $this->logSkipped($e, __FUNCTION__);
                $this->_errorCount++;
            }
        }

        return $added;
    }

    /**
     * Records in the module log why an imported record was skipped; the
     * import screen only counts them.
     */
    protected function logSkipped(\Throwable $e, string $step): void
    {
        $this->_objectManager->get(\SMCstylus\MainCore\Logger\LoggerManager::class)
            ->getForModule('SMCstylus_Blog')
            ->warning('Import: record skipped', ['source' => static::class, 'step' => $step, 'error' => $e->getMessage()]);
    }

    /**
     * The model a URL key is checked against: the record this one was
     * imported as, if it was. Checked against an empty model, a record being
     * imported again found its own key taken and was renamed `<key>1` - every
     * re-import with updates allowed moved every imported address.
     */
    protected function ownedBy(AbstractModel $model, $importedId): AbstractModel
    {
        $owner = clone $model;
        $owner->setData([])->setId($importedId ? (int)$importedId : null);

        return $owner;
    }

    /**
     * Customer ids by email, to recognise an imported author as a customer.
     * One two-column query; the importers loaded every customer as a model.
     */
    protected function customerIdsByEmail(?int $websiteId = null): array
    {
        $connection = $this->_resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->_resourceConnection->getTableName('customer_entity'), ['email', 'entity_id']);

        if ($websiteId !== null) {
            $select->where('website_id = ?', $websiteId);
        }

        return $connection->fetchPairs($select);
    }

    /**
     * The records this blog holds from a source of the given type: new id =>
     * the id the source gave it. Read from the import mark,
     * `<type>-<database>-<id>`, in one query; the importers loaded the whole
     * collection, every post's content included, to find them.
     */
    protected function importedIds(AbstractModel $model, string $type): array
    {
        $resource = $model->getResource();
        $connection = $resource->getConnection();
        $ids = [];

        $marks = $connection->fetchPairs(
            $connection->select()
                ->from($resource->getMainTable(), [$resource->getIdFieldName(), 'import_source'])
                ->where('import_source LIKE ?', addcslashes($type, '%_') . '-%')
        );

        foreach ($marks as $id => $mark) {
            $parts = explode('-', (string)$mark);
            $ids[$id] = array_pop($parts);
        }

        return $ids;
    }

    /**
     * Writes one record read from the other system.
     *
     * Each importer ended in three methods that were a list of fields and a
     * save - nine of them, differing only in which fields the source offers.
     * The lists stay with the importer that knows them; the writing happens
     * once, here.
     *
     * @param \Magento\Framework\Model\AbstractModel $model
     * @param array $source
     * @param array $fields
     *
     * @return void
     */
    protected function saveMapped($model, array $source, array $fields)
    {
        $values = [];

        foreach ($fields as $field) {
            // Explicitly null for a field the source did not send, rather than
            // the notice an undefined key used to raise on the way to the same
            // result.
            $values[$field] = $source[$field] ?? null;
        }

        // The other blog's database is the least trustworthy thing the module
        // reads: it belongs to a system nobody here administers, and a payload
        // injected into it years ago arrives looking like any other post. What
        // it carries is noted and reported; nothing is altered or refused.
        $this->noteCarrying($values);
        $model->setData($values)->save();
    }

    /**
     * Notes what a record read from elsewhere carries, under its URL key.
     */
    private function noteCarrying(array $values): void
    {
        $carrying = $this->contentScan()->scan($values);

        if ($carrying !== []) {
            $label = (string)($values['url_key'] ?? $values['name'] ?? '?');
            $this->flaggedContent[$label] = $carrying;
        }
    }

    /**
     * Writes a record read from the other system over one this blog holds.
     *
     * The importers wrote updates straight to the table, so a record that
     * arrived as an update was never looked at: the content scan below only
     * saw records that arrived as new.
     *
     * @param string $table the blog's table, unprefixed
     * @param array $source the record as read
     * @param array $fields the columns an update writes
     * @param array $where which row
     */
    protected function updateMapped(string $table, array $source, array $fields, array $where): void
    {
        $values = [];

        foreach ($fields as $field) {
            $values[$field] = $source[$field] ?? null;
        }

        $this->noteCarrying($values);
        $this->_resourceConnection->getConnection()->update(
            $this->_resourceConnection->getTableName($table),
            $values,
            $where
        );
    }

    /**
     * What the records read from the other system were carrying.
     *
     * @return array<string, string[]> record => what was found in it
     */
    public function getFlaggedContent(): array
    {
        return $this->flaggedContent;
    }

    /**
     * Resolved on use rather than taken in the constructor: every importer
     * extends this, and widening their shared signature is a change to all of
     * them and to whatever builds them.
     */
    private function contentScan(): ContentScan
    {
        return $this->scanner ??= $this->_objectManager->get(ContentScan::class);
    }
}
