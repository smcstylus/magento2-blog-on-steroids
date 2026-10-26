<?php
/**
 * SMCstylus_Blog – Collection: the rows of the comment grid.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel\Comment\Grid;

use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface as FetchStrategy;
use Magento\Framework\Data\Collection\EntityFactoryInterface as EntityFactory;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use Psr\Log\LoggerInterface as Logger;
use SMCstylus\Blog\Model\ResourceModel\Comment;

/**
 * Each comment with the name of its post and of the customer who wrote it.
 * The grid's columns are aliases in the select, so they sort as they are;
 * filters go through the map.
 */
class Collection extends SearchResult
{
    /**
     * The defaults are the table and resource: no di.xml entry names them.
     */
    public function __construct(
        EntityFactory $entityFactory,
        Logger $logger,
        FetchStrategy $fetchStrategy,
        EventManager $eventManager,
        $mainTable = 'smcstylus_blog_comment',
        $resourceModel = Comment::class
    ) {
        parent::__construct($entityFactory, $logger, $fetchStrategy, $eventManager, $mainTable, $resourceModel);
    }

    protected function _initSelect()
    {
        parent::_initSelect();

        $this->getSelect()
            ->joinLeft(
                ['mp' => $this->getTable('smcstylus_blog_post')],
                'main_table.post_id = mp.post_id',
                ['post_name' => 'name']
            )
            ->joinLeft(
                ['customer' => $this->getTable('customer_entity')],
                'main_table.customer_id = customer.entity_id',
                ['firstname', 'lastname']
            )
            ->columns([
                // CONCAT_WS skips a missing part instead of making the whole
                // name null, and TRIM takes the separator back off.
                'customer_name' => new Expression("TRIM(CONCAT_WS(' ', customer.firstname, customer.lastname))"),
                'smcstylus_created_at' => 'main_table.created_at',
            ]);

        $this->addFilterToMap('post_name', 'mp.name');
        $this->addFilterToMap('smcstylus_created_at', 'main_table.created_at');
        $this->addFilterToMap('customer_name', 'main_table.user_name');

        foreach (['comment_id', 'post_id', 'customer_id', 'status', 'content', 'created_at', 'user_name', 'store_ids'] as $column) {
            $this->addFilterToMap($column, 'main_table.' . $column);
        }

        return $this;
    }
}
