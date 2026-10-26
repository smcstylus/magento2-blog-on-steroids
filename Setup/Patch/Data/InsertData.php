<?php
/**
 * SMCstylus_Blog – Setup: the first author.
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

/**
 * A fresh installation gets one approved author, "Admin", so the first post
 * has someone to name. The class name is what Magento records as applied;
 * it stays, or the patch would run again.
 */
class InsertData implements DataPatchInterface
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
        $authors = $this->setup->getTable('smcstylus_blog_author');

        if (!$connection->fetchOne($connection->select()->from($authors, 'COUNT(*)'))) {
            $connection->insert($authors, ['name' => 'Admin', 'type' => 0, 'status' => 1]);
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
