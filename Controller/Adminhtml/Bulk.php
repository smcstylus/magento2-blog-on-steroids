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

namespace SMCstylus\Blog\Controller\Adminhtml;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

abstract class Bulk extends Action
{
    private const MAX_ENTRIES = 100;

    protected PageFactory $resultPageFactory;

    public function __construct(Context $context, PageFactory $resultPageFactory)
    {
        $this->resultPageFactory = $resultPageFactory;
        parent::__construct($context);
    }

    abstract protected function getEntityLabel(): string;
    abstract protected function getEntityFactory();
    abstract protected function getCollectionFactory();
    abstract protected function prepareEntity($entity, array $data): void;
    abstract protected function getActiveMenu(): string;

    public function execute(): Page
    {
        $report = $this->getRequest()->isPost()
            ? $this->process((array)$this->getRequest()->getPostValue())
            : null;
        if ($report) {
            $this->addReportMessages($report);
        }
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu($this->getActiveMenu());
        $page->getConfig()->getTitle()->prepend(__('SMCstylus Blog on Steroids | Add Bulk %1', $this->getEntityLabel()));

        return $page;
    }

    private function addReportMessages(array $report): void
    {
        if (isset($report['error'])) {
            $this->messageManager->addErrorMessage($report['error']);
            return;
        }
        if ($report['added']) {
            $this->messageManager->addSuccessMessage(__('Added: %1', implode(', ', $report['added'])));
        }
        if ($report['skipped']) {
            $this->messageManager->addWarningMessage(
                __('Skipped (already exist in the selected Store View): %1', implode(', ', $report['skipped']))
            );
        }
        if ($report['errors']) {
            $this->messageManager->addErrorMessage(__('Errors: %1', implode(' | ', $report['errors'])));
        }
    }

    private function process(array $post): array
    {
        $names = trim((string)($post['names'] ?? ''));
        $storeIds = array_values(array_filter(array_map('intval', (array)($post['store_ids'] ?? [])), static fn(int $id): bool => $id >= 0));
        $separator = (string)($post['separator'] ?? 'newline');

        if ($names === '') {
            return ['error' => __('Names cannot be empty.')];
        }
        if (!$storeIds) {
            return ['error' => __('Please select at least one Store View.')];
        }
        if (!in_array($separator, ['newline', 'comma'], true)) {
            return ['error' => __('Invalid separator.')];
        }

        $entries = $separator === 'comma' ? explode(',', $names) : preg_split('/\R/u', $names);
        $entries = array_values(array_filter(array_map('trim', $entries ?: []), static fn(string $name): bool => $name !== ''));
        if (count($entries) > self::MAX_ENTRIES) {
            return ['error' => __('A bulk operation can contain at most %1 entries.', self::MAX_ENTRIES)];
        }
        $storeIds = array_values(array_unique($storeIds));
        $storedIds = in_array(0, $storeIds, true) ? '0' : implode(',', $storeIds);
        $existing = [];

        foreach ($this->getCollectionFactory()->create() as $item) {
            $existing[$this->normalize((string)$item->getName())][] = $this->parseStoreIds($item->getData('store_ids'));
        }

        $added = [];
        $skipped = [];
        $errors = [];
        $seen = [];
        foreach ($entries as $name) {
            $key = $this->normalize($name);
            if (isset($seen[$key]) || $this->hasMatchingStore($existing[$key] ?? [], $storeIds)) {
                $skipped[] = $name;
                continue;
            }

            try {
                $entity = $this->getEntityFactory()->create();
                $this->prepareEntity($entity, [
                    'name' => $name,
                    'store_ids' => $storedIds,
                    'enabled' => (int)($post['status'] ?? 1),
                    'translation_group_id' => trim((string)($post['translation_group_id'] ?? '')),
                ]);
                $entity->save();
                $added[] = $name;
                $seen[$key] = true;
                $existing[$key][] = $this->parseStoreIds($storedIds);
            } catch (LocalizedException|Exception $e) {
                $errors[] = $name . ': ' . $e->getMessage();
            }
        }

        return compact('added', 'skipped', 'errors');
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    private function parseStoreIds($value): array
    {
        if (trim((string)$value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('intval', explode(',', (string)$value)), static fn(int $id): bool => $id >= 0));
    }

    private function hasMatchingStore(array $existingStoreSets, array $selectedStoreIds): bool
    {
        foreach ($existingStoreSets as $existingStoreIds) {
            if (in_array(0, $existingStoreIds, true) || in_array(0, $selectedStoreIds, true)
                || array_intersect($existingStoreIds, $selectedStoreIds)) {
                return true;
            }
        }

        return false;
    }
}
