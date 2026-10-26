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

namespace SMCstylus\Blog\Ui\Component\Listing\Column\Store;

use Magento\Store\Model\System\Store as SystemStore;
use Magento\Framework\Data\OptionSourceInterface;

class Options implements OptionSourceInterface
{
    protected $systemStore;

    public function __construct(SystemStore $systemStore)
    {
        $this->systemStore = $systemStore;
    }

    public function toOptionArray(): array
    {
        $options = [['label' => __('All Store Views'), 'value' => '0']];
        foreach ($this->systemStore->getWebsiteCollection() as $website) {
            $websiteOptions = [];
            foreach ($this->systemStore->getGroupCollection() as $group) {
                if ($group->getWebsiteId() != $website->getId()) {
                    continue;
                }
                $groupOptions = [];
                foreach ($this->systemStore->getStoreCollection() as $store) {
                    if ($store->getGroupId() != $group->getId()) {
                        continue;
                    }
                    $groupOptions[] = [
                        'label' => $store->getName(),
                        'value' => $store->getId(),
                    ];
                }
                if ($groupOptions) {
                    $websiteOptions[] = [
                        'label' => $group->getName(),
                        'value' => $groupOptions,
                    ];
                }
            }
            if ($websiteOptions) {
                $options[] = [
                    'label' => $website->getName(),
                    'value' => $websiteOptions,
                ];
            }
        }
        return $options;
    }
}
