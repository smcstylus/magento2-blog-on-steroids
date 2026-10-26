<?php
/**
 * SMCstylus_Blog – Store views for the "Set Store View" action.
 *
 * Builds the mass action entries from the store views this
 * installation actually has, instead of a list written into the
 * listing XML. A store added, renamed or removed in
 * Stores > All Stores shows up here on the next page load.
 *
 * The listing passes the controller path and the parameter name, so
 * one class serves posts, categories, tags and topics.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Ui\Component\MassAction\Store;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\System\Store as SystemStore;

/**
 * The mass action entries come from jsonSerialize(); OptionSourceInterface is
 * implemented because the UI config only accepts classes of that kind as a
 * configurable object argument.
 */
class Options implements \JsonSerializable, OptionSourceInterface
{
    /** @var SystemStore */
    private SystemStore $systemStore;

    /** @var UrlInterface */
    private UrlInterface $urlBuilder;

    /**
     * urlPath and paramName, supplied by the listing that uses this class.
     *
     * @var array<string, string>
     */
    private array $data;

    /** @var array<int, array<string, mixed>>|null */
    private ?array $options = null;

    /**
     * @param SystemStore $systemStore
     * @param UrlInterface $urlBuilder
     * @param array<string, string> $data
     */
    public function __construct(
        SystemStore $systemStore,
        UrlInterface $urlBuilder,
        array $data = []
    ) {
        $this->systemStore = $systemStore;
        $this->urlBuilder = $urlBuilder;
        $this->data = $data;
    }

    /**
     * One entry for "All Store Views", then one per store view.
     *
     * @return array<int, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        if ($this->options !== null) {
            return $this->options;
        }

        $this->options = [$this->entry(0, (string)__('All Store Views'))];

        // With a single website the website name adds nothing, so it is only
        // shown when there is more than one to tell apart.
        $websites = $this->systemStore->getWebsiteCollection();
        $showWebsite = count($websites) > 1;

        foreach ($websites as $website) {
            foreach ($this->systemStore->getGroupCollection() as $group) {
                if ((int)$group->getWebsiteId() !== (int)$website->getId()) {
                    continue;
                }

                foreach ($this->systemStore->getStoreCollection() as $store) {
                    if ((int)$store->getGroupId() !== (int)$group->getId()) {
                        continue;
                    }

                    $label = $showWebsite
                        ? sprintf('%s / %s', $website->getName(), $store->getName())
                        : (string)$store->getName();

                    $this->options[] = $this->entry((int)$store->getId(), $label);
                }
            }
        }

        return $this->options;
    }

    /**
     * The same store views as plain value and label pairs.
     *
     * @return array<int, array{value: int|string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->jsonSerialize() as $entry) {
            $options[] = [
                'value' => (int)substr((string)$entry['type'], strlen('store_')),
                'label' => (string)$entry['label'],
            ];
        }

        return $options;
    }

    /**
     * One mass action entry.
     *
     * @param int $storeId
     * @param string $label
     * @return array<string, mixed>
     */
    private function entry(int $storeId, string $label): array
    {
        $entry = [
            'type' => 'store_' . $storeId,
            'label' => $label,
            '__disableTmpl' => true,
        ];

        $urlPath = $this->data['urlPath'] ?? '';
        $paramName = $this->data['paramName'] ?? '';
        if ($urlPath !== '' && $paramName !== '') {
            $entry['url'] = $this->urlBuilder->getUrl($urlPath, [$paramName => $storeId]);
        }

        return $entry;
    }
}
