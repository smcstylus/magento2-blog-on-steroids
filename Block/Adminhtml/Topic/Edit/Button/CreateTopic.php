<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for CreateTopic.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Topic\Edit\Button;

use SMCstylus\Blog\Block\Adminhtml\AbstractCreateButton;

/**
 * Class CreateTopic
 * @package SMCstylus\Blog\Block\Adminhtml\Topic\Edit\Button
 */
class CreateTopic extends AbstractCreateButton
{
    /**
     * @return \Magento\Framework\Phrase
     */
    protected function buttonLabel()
    {
        return __('Create Topic');
    }
}
