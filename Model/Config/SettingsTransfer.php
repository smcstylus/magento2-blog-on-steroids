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

namespace SMCstylus\Blog\Model\Config;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;

/** Transfers all explicitly saved Blog settings between matching store codes. */
class SettingsTransfer
{
    private const PATH_PREFIX = 'smcblog/';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager,
        private readonly ReinitableConfigInterface $config,
        private readonly TypeListInterface $cacheTypeList
    ) {
    }

    /**
     * @return array{format: string, version: int, settings: list<array<string, string>>}
     */
    public function export(): array
    {
        $connection = $this->resource->getConnection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->resource->getTableName('core_config_data'), ['scope', 'scope_id', 'path', 'value'])
                ->where('path LIKE ?', self::PATH_PREFIX . '%')
                ->order(['scope', 'scope_id', 'path'])
        );

        $settings = [];
        foreach ($rows as $row) {
            $scope = (string)$row['scope'];
            $settings[] = [
                'scope' => $scope,
                'scope_code' => $this->getScopeCode($scope, (int)$row['scope_id']),
                'path' => (string)$row['path'],
                'value' => (string)$row['value'],
            ];
        }

        return [
            'format' => 'smcstylus-blog-settings',
            'version' => 1,
            'settings' => $settings,
        ];
    }

    /** Replaces all explicitly saved Blog settings using a validated export payload. */
    public function import(array $payload): int
    {
        if (($payload['format'] ?? null) !== 'smcstylus-blog-settings' || (int)($payload['version'] ?? 0) !== 1) {
            throw new LocalizedException(__('This is not a supported Blog settings export.'));
        }

        $entries = $payload['settings'] ?? null;
        if (!is_array($entries)) {
            throw new LocalizedException(__('The settings export has no settings list.'));
        }

        $rows = [];
        $seen = [];
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                throw new LocalizedException(__('Every imported setting must be an object.'));
            }

            $scope = (string)($entry['scope'] ?? '');
            $path = (string)($entry['path'] ?? '');
            $value = $entry['value'] ?? null;
            if (!in_array($scope, ['default', 'websites', 'stores'], true)
                || !str_starts_with($path, self::PATH_PREFIX)
                || (!is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value) && $value !== null)) {
                throw new LocalizedException(__('The settings export contains an invalid setting.'));
            }

            $scopeId = $this->getScopeId($scope, (string)($entry['scope_code'] ?? ''));
            $key = $scope . ':' . $scopeId . ':' . $path;
            if (isset($seen[$key])) {
                throw new LocalizedException(__('The settings export contains duplicate scoped settings.'));
            }
            $seen[$key] = true;
            $rows[] = [
                'scope' => $scope,
                'scope_id' => $scopeId,
                'path' => $path,
                'value' => $value === null ? '' : (string)$value,
            ];
        }

        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('core_config_data');
        $connection->beginTransaction();
        try {
            $connection->delete($table, ['path LIKE ?' => self::PATH_PREFIX . '%']);
            if ($rows !== []) {
                $connection->insertMultiple($table, $rows);
            }
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw new LocalizedException(__('Blog settings could not be imported.'), $exception);
        }

        $this->config->reinit();
        $this->cacheTypeList->cleanType('config');
        $this->cacheTypeList->cleanType('full_page');

        return count($rows);
    }

    private function getScopeCode(string $scope, int $scopeId): string
    {
        return match ($scope) {
            'default' => 'default',
            'websites' => (string)$this->storeManager->getWebsite($scopeId)->getCode(),
            'stores' => (string)$this->storeManager->getStore($scopeId)->getCode(),
            default => throw new LocalizedException(__('Unsupported configuration scope "%1".', $scope)),
        };
    }

    private function getScopeId(string $scope, string $scopeCode): int
    {
        try {
            return match ($scope) {
                'default' => 0,
                'websites' => (int)$this->storeManager->getWebsite($scopeCode)->getId(),
                'stores' => (int)$this->storeManager->getStore($scopeCode)->getId(),
            };
        } catch (\Throwable $exception) {
            throw new LocalizedException(__('The imported %1 scope "%2" does not exist.', $scope, $scopeCode), $exception);
        }
    }
}
