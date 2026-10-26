<?php
/**
 * SMCstylus_Blog – Data patch: put Type of Comment back with the comments.
 *
 * The setting that chooses between native, Disqus and no comments had
 * drifted into `Post View Content > Post View`, while every setting it governs
 * - the forum name, the approval rule - stayed in Comments. So
 * the field that decides which of those apply sat in a different section from
 * all of them, and `Helper\Data::getCommentConfig()` carried a special case to
 * read it from the odd place.
 *
 * It is declared in Comments now. This carries whatever each scope had chosen
 * across to the path the field writes to, so nobody's choice is lost and
 * nobody's blog silently changes how it takes comments.
 *
 * A value already at the new path wins: it is the more recent of the two.
 * Safe to run again - after the first pass there is nothing left to move.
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

class MoveCommentTypeSetting implements DataPatchInterface
{
    private const WAS = 'smcblog/post_view_content/post_view/type';
    private const NOW = 'smcblog/comment/type';

    public function __construct(private readonly ModuleDataSetupInterface $moduleDataSetup)
    {
    }

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('core_config_data');

        $already = [];
        foreach ($connection->fetchAll(
            $connection->select()->from($table, ['scope', 'scope_id'])->where('path = ?', self::NOW)
        ) as $row) {
            $already[$row['scope'] . ':' . $row['scope_id']] = true;
        }

        foreach ($connection->fetchAll(
            $connection->select()->from($table, ['config_id', 'scope', 'scope_id', 'value'])->where('path = ?', self::WAS)
        ) as $row) {
            if (!isset($already[$row['scope'] . ':' . $row['scope_id']])) {
                $connection->insert($table, [
                    'scope' => $row['scope'],
                    'scope_id' => $row['scope_id'],
                    'path' => self::NOW,
                    'value' => $row['value'],
                ]);
            }

            $connection->delete($table, ['config_id = ?' => (int)$row['config_id']]);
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
