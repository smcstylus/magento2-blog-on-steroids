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

namespace SMCstylus\Blog\Model\ResourceModel\PostHistory;

use DateTime;
use DateTimeZone;
use Exception;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use SMCstylus\Blog\Model\PostHistory;
use Psr\Log\LoggerInterface;

/**
 * Class Collection
 * @package SMCstylus\Blog\Model\ResourceModel\PostLike
 */
class Collection extends AbstractCollection
{
    /**
     * @var TimezoneInterface
     */
    private $localeDate;

    /**
     * @var ResolverInterface
     */
    private $localeResolver;

    /**
     * Collection constructor.
     *
     * @param TimezoneInterface $localeDate
     * @param ResolverInterface $localeResolver
     * @param EntityFactoryInterface $entityFactory
     * @param LoggerInterface $logger
     * @param FetchStrategyInterface $fetchStrategy
     * @param ManagerInterface $eventManager
     * @param AdapterInterface|null $connection
     * @param AbstractDb|null $resource
     */
    public function __construct(
        TimezoneInterface $localeDate,
        ResolverInterface $localeResolver,
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager,
        ?AdapterInterface $connection = null,
        ?AbstractDb $resource = null
    ) {
        $this->localeDate = $localeDate;
        $this->localeResolver = $localeResolver;

        parent::__construct($entityFactory, $logger, $fetchStrategy, $eventManager, $connection, $resource);
    }

    /**
     * Define model & resource model
     */
    protected function _construct()
    {
        $this->_init(PostHistory::class, \SMCstylus\Blog\Model\ResourceModel\PostHistory::class);
    }

    /**
     * Add field filter to collection
     *
     * @param string|array $field
     * @param null|string|array $condition
     *
     * @return \Magento\Framework\Data\Collection\AbstractDb
     * @see self::_getConditionSql for $condition
     *
     */
    public function addFieldToFilter($field, $condition = null)
    {
        if (!is_array($field)) {
            $this->_select->where(
                $this->_translateCondition($field, $condition),
                null,
                Select::TYPE_CONDITION
            );

            return $this;
        }

        // Several fields at once means "any of these", each paired with the
        // condition sharing its key.
        $alternatives = [];

        foreach ($field as $key => $name) {
            $alternatives[] = '(' . $this->_translateCondition($name, $condition[$key] ?? null) . ')';
        }

        $this->_select->where(
            implode(' ' . Select::SQL_OR . ' ', $alternatives),
            null,
            Select::TYPE_CONDITION
        );

        return $this;
    }

    /**
     * @return Collection
     * @throws Exception
     */
    protected function _afterLoad()
    {
        foreach ($this->getItems() as $item) {
            $storedDate = $item->getData('updated_at');

            // A revision with no date is left as it is rather than taking the
            // whole grid down with it: in PHP 8 handing null to DateTime is a
            // TypeError, so one such row used to make the history tab
            // unreachable for its post.
            if (empty($storedDate)) {
                continue;
            }

            $convertedDate = $this->localeDate->date(
                new DateTime($storedDate, new DateTimeZone('UTC')),
                $this->localeResolver->getLocale(),
                true
            );
            $item->setData('updated_at', $convertedDate->format('M j, Y h:i:s A'));
        }

        return parent::_afterLoad();
    }
}
