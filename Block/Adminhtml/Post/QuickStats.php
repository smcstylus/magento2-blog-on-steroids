<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for QuickStats.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post;

use Magento\Backend\Block\Template;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * Class QuickStats
 * @package SMCstylus\Blog\Block\Adminhtml\Post
 */
class QuickStats extends Template
{
    /**
     * @var CollectionFactory
     */
    protected $collectionFactory;

    /**
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var array|null
     */
    private $stats;

    /**
     * QuickStats constructor.
     * @param Template\Context $context
     * @param CollectionFactory $collectionFactory
     * @param array $data
     */
    public function __construct(
        Template\Context $context,
        CollectionFactory $collectionFactory,
        array $data = []
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->storeManager = $context->getStoreManager();
        parent::__construct($context, $data);
    }

    /**
     * @return array
     */
    public function getStats()
    {
        if ($this->stats !== null) {
            return $this->stats;
        }

        $collection = $this->collectionFactory->create();
        $collection->addFieldToSelect(['enabled', 'store_ids', 'trashed_at']);
        $stats = [
            'total' => ['count' => 0, 'stores' => []],
            'published' => ['count' => 0, 'stores' => []],
            'draft' => ['count' => 0, 'stores' => []],
            'trashed' => ['count' => 0, 'stores' => []],
        ];

        foreach ($collection as $post) {
            $status = $post->getTrashedAt()
                ? 'trashed'
                : ((int) $post->getEnabled() === 1 ? 'published' : 'draft');

            ++$stats[$status]['count'];
            $this->addStoreViews($stats[$status]['stores'], (string) $post->getStoreIds());

            if ($status !== 'trashed') {
                ++$stats['total']['count'];
                $this->addStoreViews($stats['total']['stores'], (string) $post->getStoreIds());
            }
        }

        return $this->stats = $stats;
    }

    /**
     * Adds a post to each of its effective store-view statistics.
     *
     * A zero store ID means the post is assigned globally, so it applies to
     * every storefront store view.
     *
     * @param array $storeViews
     * @param string $storeIds
     * @return void
     */
    private function addStoreViews(array &$storeViews, string $storeIds): void
    {
        $assignedStoreIds = [];

        foreach (explode(',', $storeIds) as $storeId) {
            $storeId = (int) trim($storeId);
            if ($storeId === 0) {
                foreach ($this->storeManager->getStores() as $store) {
                    $assignedStoreIds[(int) $store->getId()] = true;
                }

                break;
            }

            $assignedStoreIds[$storeId] = true;
        }

        foreach (array_keys($assignedStoreIds) as $storeId) {
            $storeViews[$storeId] = ($storeViews[$storeId] ?? 0) + 1;
        }
    }

    /**
     * @param array $storeCounts
     * @return string
     */
    public function formatStoreCounts(array $storeCounts): string
    {
        $labels = [];
        foreach ($this->storeManager->getStores() as $store) {
            $count = $storeCounts[(int) $store->getId()] ?? 0;
            if ($count === 0) {
                continue;
            }

            $labels[] = sprintf(
                '%d %s',
                $count,
                strtoupper((string) $store->getCode())
            );
        }

        return implode(' · ', $labels) ?: '0';
    }
}
