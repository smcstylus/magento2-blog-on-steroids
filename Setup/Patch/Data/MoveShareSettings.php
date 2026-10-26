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

namespace SMCstylus\Blog\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * The Facebook and X share switches sat in groups of their own; they now sit
 * in one list with the other share buttons. Whatever a store had chosen moves
 * with them, scope by scope.
 */
class MoveShareSettings implements DataPatchInterface
{
    private const MOVES = [
        'smcblog/platforms/fb_platform/fb_share' => 'smcblog/platforms/facebook_share',
        'smcblog/platforms/x_platform/x_share' => 'smcblog/platforms/x_share',
    ];

    public function __construct(private readonly ModuleDataSetupInterface $moduleDataSetup)
    {
    }

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('core_config_data');

        foreach (self::MOVES as $was => $now) {
            foreach ($connection->fetchAll($connection->select()->from($table)->where('path = ?', $was)) as $row) {
                $connection->insertOnDuplicate($table, [
                    'scope' => $row['scope'],
                    'scope_id' => $row['scope_id'],
                    'path' => $now,
                    'value' => $row['value'],
                ], ['value']);
            }
            $connection->delete($table, ['path = ?' => $was]);
        }

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
