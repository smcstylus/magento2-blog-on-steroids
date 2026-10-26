<?php
/**
 * SMCstylus_Blog – Data patch: repair the category children counters.
 *
 * `children_count` was maintained by two updates that passed their arithmetic
 * as a plain string rather than as a SQL expression, so MySQL read
 * "children_count + 1" as a number - which is zero - and every ancestor's
 * counter was set to nothing instead of being moved by one. Creating a category
 * did it, and so did deleting one; only moving a branch was expressed
 * correctly, which is how counters ended up negative.
 *
 * The code is fixed, but the numbers it left behind are not. The counter is by
 * definition how many categories hang below a given one, and `path` says that
 * exactly, so every counter is recomputed from the paths. Nothing is guessed
 * and the patch may be run again safely.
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
 * Class RecalculateCategoryChildrenCount
 *
 * @package SMCstylus\Blog\Setup\Patch\Data
 */
class RecalculateCategoryChildrenCount implements DataPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * RecalculateCategoryChildrenCount constructor.
     *
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
    }

    /**
     * Recomputes every category's children counter from the stored paths.
     *
     * @return $this
     */
    public function apply()
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('smcstylus_blog_category');

        $categories = $connection->fetchPairs(
            $connection->select()->from($table, ['category_id', 'path'])
        );

        // Counting in PHP over the whole set, rather than one correlated
        // subquery per row: a blog has few categories and this runs once.
        $descendants = [];

        foreach ($categories as $categoryId => $path) {
            $descendants[$categoryId] = 0;

            foreach ($categories as $otherPath) {
                if (strpos((string)$otherPath, $path . '/') === 0) {
                    $descendants[$categoryId]++;
                }
            }
        }

        foreach ($descendants as $categoryId => $count) {
            $connection->update(
                $table,
                ['children_count' => $count],
                ['category_id = ?' => (int)$categoryId]
            );
        }

        return $this;
    }

    /**
     * @return array
     */
    public static function getDependencies()
    {
        return [
            InsertRootCategory::class
        ];
    }

    /**
     * @return array
     */
    public function getAliases()
    {
        return [];
    }
}
