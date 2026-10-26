<?php
/**
 * SMCstylus_Blog – Setup: the root of the category tree.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

declare(strict_types=1);

namespace SMCstylus\Blog\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use SMCstylus\Blog\Model\Category;

/**
 * Every category hangs under one hidden root, whose id the tree code takes
 * to be 1. It was inserted without an id, so it was 1 only while the table's
 * counter happened to start there. The class name is what Magento records as
 * applied; it stays, or the patch would run again.
 */
class InsertRootCategory implements DataPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $setup;

    public function __construct(ModuleDataSetupInterface $moduleDataSetup)
    {
        $this->setup = $moduleDataSetup;
    }

    public function apply()
    {
        $connection = $this->setup->getConnection();
        $categories = $this->setup->getTable('smcstylus_blog_category');

        if (!$connection->fetchOne($connection->select()->from($categories, 'COUNT(*)'))) {
            $connection->insert($categories, [
                'category_id' => Category::ROOT_CATEGORY_ID,
                'parent_id' => null,
                'path' => (string)Category::ROOT_CATEGORY_ID,
                'position' => 0,
                'children_count' => 0,
                'level' => 0,
                'name' => 'ROOT',
                'url_key' => 'root',
                'store_ids' => '0',
            ]);
        }

        return $this;
    }

    public function getAliases()
    {
        return [];
    }

    public static function getDependencies()
    {
        return [];
    }
}
