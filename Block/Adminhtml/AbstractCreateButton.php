<?php
/**
 * SMCstylus_Blog – Block: shared save button for the create-term modals.
 *
 * The tag and topic creation modals are submitted by the same button, which
 * differs only in what it is called. A subclass supplies that label.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

/**
 * Class AbstractCreateButton
 * @package SMCstylus\Blog\Block\Adminhtml
 */
abstract class AbstractCreateButton implements ButtonProviderInterface
{
    /**
     * What this button is called.
     *
     * @return mixed
     */
    abstract protected function buttonLabel();

    /**
     * @return array
     */
    public function getButtonData()
    {
        return [
            'label' => $this->buttonLabel(),
            'class' => 'save primary',
            'data_attribute' => [
                'mage-init' => ['button' => ['event' => 'save']],
                'form-role' => 'save',
            ],
            'sort_order' => 10
        ];
    }
}
