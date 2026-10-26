<?php
/**
 * SMCstylus_Blog – Block: the topic editor.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Topic;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Phrase;
use SMCstylus\Blog\Block\Adminhtml\RecordEdit;

class Edit extends RecordEdit
{
    protected const KIND = 'topic';

    protected function headingFor(AbstractModel $record): Phrase
    {
        return __("Edit Topic '%1'", $this->escapeHtml($record->getName()));
    }

    protected function newHeading(): Phrase
    {
        return __('New Topic');
    }
}
