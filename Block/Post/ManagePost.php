<?php
/**
 * SMCstylus_Blog – Block: the popup where an author writes a post.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Post;

use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Helper\Data;

class ManagePost extends Frontend
{
    /**
     * The options of the three pickers, as the popup's script reads them.
     */
    public function getCategoriesTree()
    {
        return Data::jsonEncode($this->forThisStore((array)$this->categoryOptions->getCategoriesTree()));
    }

    public function getTopicTree()
    {
        return Data::jsonEncode($this->forThisStore((array)$this->topicOptions->getTopicsCollection()));
    }

    public function getTagTree()
    {
        return Data::jsonEncode($this->forThisStore((array)$this->tagOptions->getTagsCollection()));
    }

    /**
     * Whether the store runs Porto or a theme built on it, which needs the
     * picker's icons and offsets set apart. Only Porto itself used to count,
     * so a child theme - the usual way to run Porto - never got them.
     */
    public function checkTheme()
    {
        return $this->themeDescendsFrom('Smartwave/porto');
    }

    /**
     * The terms an author may pick on this store view: its own and those for
     * every store view, by name. An author writes for the store they are on
     * - the post is saved to it - and the pickers offered the terms of every
     * store, in database order. A category is kept while any category below
     * it is.
     */
    private function forThisStore(array $options): array
    {
        $storeId = (int)$this->helperData->getCurrentStoreId();
        $kept = [];

        foreach ($options as $option) {
            if (!empty($option['optgroup'])) {
                $option['optgroup'] = $this->forThisStore($option['optgroup']);
            }

            $stores = array_map('intval', (array)($option['stores'] ?? [0]));
            $here = !$stores || in_array(0, $stores, true) || in_array($storeId, $stores, true);

            if ($here || !empty($option['optgroup'])) {
                if (empty($option['optgroup'])) {
                    unset($option['optgroup']);
                }
                $kept[] = $option;
            }
        }

        $collator = class_exists(\Collator::class) ? new \Collator('root') : null;
        usort($kept, static fn($a, $b) => $collator
            ? $collator->compare((string)($a['label'] ?? ''), (string)($b['label'] ?? ''))
            : strnatcasecmp((string)($a['label'] ?? ''), (string)($b['label'] ?? '')));

        return $kept;
    }
}
