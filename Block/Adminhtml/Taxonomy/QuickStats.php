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

namespace SMCstylus\Blog\Block\Adminhtml\Taxonomy;

use Magento\Backend\Block\Template;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;
use SMCstylus\Blog\Model\Config\Source\Comments\Status as CommentStatus;
use SMCstylus\Blog\Model\ResourceModel\ApiKey\CollectionFactory as ApiKeyCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Author\CollectionFactory as AuthorCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Comment\CollectionFactory as CommentCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Tag\CollectionFactory as TagCollectionFactory;
use SMCstylus\Blog\Model\ResourceModel\Topic\CollectionFactory as TopicCollectionFactory;

class QuickStats extends Template
{
    private ?array $stats = null;

    public function __construct(
        Template\Context $context,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        private readonly TagCollectionFactory $tagCollectionFactory,
        private readonly TopicCollectionFactory $topicCollectionFactory,
        private readonly AuthorCollectionFactory $authorCollectionFactory,
        private readonly CommentCollectionFactory $commentCollectionFactory,
        private readonly ApiKeyCollectionFactory $apiKeyCollectionFactory,
        private readonly StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getStats(): array
    {
        if ($this->stats !== null) {
            return $this->stats;
        }

        $stats = [
            'total' => ['count' => 0, 'stores' => []],
            'enabled' => ['count' => 0, 'stores' => []],
        ];

        foreach ($this->getCollection() as $item) {
            ++$stats['total']['count'];
            $this->addStoreViews($stats['total']['stores'], (string)$item->getStoreIds());

            if (!$this->countsAsSecond($item)) {
                continue;
            }

            ++$stats['enabled']['count'];
            $this->addStoreViews($stats['enabled']['stores'], (string)$item->getStoreIds());
        }

        return $this->stats = $stats;
    }

    /**
     * What the second card counts, which is not the same thing for everything:
     * a tag is enabled, an author or a comment is approved, a key is usable.
     */
    private function countsAsSecond($item): bool
    {
        return match ($this->getData('entity_type')) {
            'author' => (int)$item->getStatus() === (int)AuthorStatus::APPROVED,
            'comment' => (int)$item->getStatus() === CommentStatus::APPROVED,
            'apikey' => $item->isActive(),
            default => (int)$item->getEnabled() === 1,
        };
    }

    /**
     * The heading on the second card.
     */
    public function getSecondLabel(): string
    {
        return match ($this->getData('entity_type')) {
            'author', 'comment' => (string)__('Approved'),
            'apikey' => (string)__('Active'),
            default => (string)__('Enabled'),
        };
    }

    /**
     * Whether these records belong to store views at all. Authors and keys do
     * not, so the line that counts them per store is left off.
     */
    public function hasStoreScope(): bool
    {
        return !in_array($this->getData('entity_type'), ['author', 'apikey'], true);
    }

    public function formatStoreCounts(array $storeCounts): string
    {
        $labels = [];
        foreach ($this->storeManager->getStores() as $store) {
            $count = $storeCounts[(int)$store->getId()] ?? 0;
            if ($count > 0) {
                $labels[] = sprintf('%d %s', $count, strtoupper((string)$store->getCode()));
            }
        }

        return implode(' · ', $labels) ?: '0';
    }

    private function getCollection()
    {
        return match ($this->getData('entity_type')) {
            'category' => $this->categoryCollectionFactory->create(),
            'tag' => $this->tagCollectionFactory->create(),
            'topic' => $this->topicCollectionFactory->create(),
            'author' => $this->authorCollectionFactory->create(),
            'comment' => $this->commentCollectionFactory->create(),
            'apikey' => $this->apiKeyCollectionFactory->create(),
            default => throw new \InvalidArgumentException('Unknown entity type for the quick stats.'),
        };
    }

    private function addStoreViews(array &$storeViews, string $storeIds): void
    {
        foreach (explode(',', $storeIds) as $storeId) {
            $storeId = (int)trim($storeId);
            if ($storeId === 0) {
                foreach ($this->storeManager->getStores() as $store) {
                    $storeViews[(int)$store->getId()] = ($storeViews[(int)$store->getId()] ?? 0) + 1;
                }

                return;
            }

            $storeViews[$storeId] = ($storeViews[$storeId] ?? 0) + 1;
        }
    }
}
