<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel\Post\Grid;

use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use Psr\Log\LoggerInterface;

class Collection extends SearchResult
{
    /**
     * The post listing hides what sits in the bin; the bin listing shows
     * only that. BinCollection flips this flag, everything else is shared.
     *
     * @var bool
     */
    protected $binOnly = false;

    /**
     * @inheritdoc
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $this->getSelect()->where(
            'main_table.trashed_at IS ' . ($this->binOnly ? 'NOT NULL' : 'NULL')
        );

        return $this;
    }

    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager,
        $mainTable = 'smcstylus_blog_post',
        $resourceModel = \SMCstylus\Blog\Model\ResourceModel\Post::class,
        AdapterInterface $connection = null,
        AbstractDb $resource = null
    ) {
        parent::__construct($entityFactory, $logger, $fetchStrategy, $eventManager, $mainTable, $resourceModel, $connection, $resource);
    }

    public function addFieldToFilter($field, $condition = null)
    {
        if ($field === 'store_ids' && isset($condition['eq'])) {
            $storeId = (int)$condition['eq'];
            if ($storeId === 0) {
                return $this;
            }
            $this->getSelect()->where(
                'FIND_IN_SET(?, main_table.store_ids) OR FIND_IN_SET(0, main_table.store_ids)',
                $storeId
            );
            return $this;
        }
        return parent::addFieldToFilter($field, $condition);
    }
}
