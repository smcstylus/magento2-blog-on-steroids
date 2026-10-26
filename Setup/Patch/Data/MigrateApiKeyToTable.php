<?php
/**
 * SMCstylus_Blog – Data patch: move the single API key into the key table.
 *
 * The API used to authenticate against one key kept in configuration, in plain
 * text. Keys live in `smcstylus_blog_api_key` now, stored as a digest, so a
 * copy of the database yields no usable credential.
 *
 * The key already in configuration is carried over under the name "Imported
 * key" so that whatever is using it keeps working, and the configuration value
 * is then removed - there is nowhere left to read it from, which is the point.
 * Anyone who needs the key in hand again generates a new one.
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
use SMCstylus\Blog\Model\ApiKey;

/**
 * Class MigrateApiKeyToTable
 *
 * @package SMCstylus\Blog\Setup\Patch\Data
 */
class MigrateApiKeyToTable implements DataPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
    }

    /**
     * @return $this
     */
    public function apply()
    {
        $connection = $this->moduleDataSetup->getConnection();
        $config = $this->moduleDataSetup->getTable('core_config_data');
        $keys = $this->moduleDataSetup->getTable('smcstylus_blog_api_key');

        $stored = $connection->fetchAll(
            $connection->select()
                ->from($config, ['config_id', 'value'])
                ->where('path = ?', 'smcblog/advanced/api_key')
        );

        foreach ($stored as $row) {
            $key = trim((string)$row['value']);

            if ($key === '') {
                $connection->delete($config, ['config_id = ?' => $row['config_id']]);
                continue;
            }

            $digest = ApiKey::digest($key);

            $already = $connection->fetchOne(
                $connection->select()->from($keys, 'key_id')->where('key_hash = ?', $digest)
            );

            if (!$already) {
                $connection->insert($keys, [
                    'label' => 'Imported key',
                    'key_hash' => $digest,
                    'key_prefix' => substr($key, 0, ApiKey::PREFIX_LENGTH),
                    'key_suffix' => substr($key, -ApiKey::SUFFIX_LENGTH),
                    'created_by' => 'setup:upgrade',
                    'created_at' => gmdate('Y-m-d H:i:s')
                ]);
            }

            // The plain text goes, now that the digest can recognise the key.
            $connection->delete($config, ['config_id = ?' => $row['config_id']]);
        }

        return $this;
    }

    /**
     * @return array
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @return array
     */
    public function getAliases()
    {
        return [];
    }
}
