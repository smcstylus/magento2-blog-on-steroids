<?php
/**
 * SMCstylus_Blog – Store data for the term pickers.
 *
 * The category, topic and tag pickers on the post form each need the
 * same two things for every term: which store views it belongs to, and
 * how to label it when the store is ambiguous. This puts that in one
 * place instead of three.
 *
 * A term stored against "All Store Views" belongs to every store, so it
 * stays in the list whichever store is picked.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer;

use Magento\Store\Model\StoreManagerInterface;

trait StoreAwareTerms
{
    /**
     * Store view names by id, built once per request.
     *
     * @var array<int, string>|null
     */
    private ?array $storeNames = null;

    /**
     * The store ids a term is assigned to, as integers.
     *
     * @param mixed $storeIds raw column value, comma separated
     * @return int[]
     */
    private function termStoreIds($storeIds): array
    {
        if (is_array($storeIds)) {
            $raw = $storeIds;
        } else {
            $raw = explode(',', (string)$storeIds);
        }

        $ids = array_values(array_unique(array_map('intval', array_filter($raw, static function ($value) {
            return $value !== '' && $value !== null;
        }))));

        return $ids;
    }

    /**
     * " [FR, RO]" for a term, or " [All Store Views]" when it is global.
     * Empty when the store views cannot be named.
     *
     * @param int[] $storeIds
     * @return string
     */
    private function termStoreSuffix(array $storeIds): string
    {
        if (!$storeIds) {
            return '';
        }

        $names = $this->getStoreNames();
        $labels = [];
        foreach ($storeIds as $id) {
            if ($id === 0) {
                return ' [' . __('All Store Views') . ']';
            }
            if (isset($names[$id])) {
                $labels[] = $names[$id];
            }
        }

        return $labels ? ' [' . implode(', ', $labels) . ']' : '';
    }

    /**
     * Store view names by id.
     *
     * @return array<int, string>
     */
    private function getStoreNames(): array
    {
        if ($this->storeNames === null) {
            $this->storeNames = [];
            foreach ($this->getStoreManagerForTerms()->getStores() as $store) {
                $this->storeNames[(int)$store->getId()] = (string)$store->getName();
            }
        }

        return $this->storeNames;
    }

    /**
     * Each renderer injects its own store manager.
     *
     * @return StoreManagerInterface
     */
    abstract protected function getStoreManagerForTerms(): StoreManagerInterface;
}
