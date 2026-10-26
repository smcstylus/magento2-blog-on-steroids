<?php
/**
 * SMCstylus_Blog – Block: the author editor.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Author;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Phrase;
use SMCstylus\Blog\Block\Adminhtml\RecordEdit;

class Edit extends RecordEdit
{
    protected const KIND = 'author';

    protected const CONTINUE_LABEL = 'Save And Continue Edit';

    protected function _construct()
    {
        $this->_objectId = 'user_id';
        parent::_construct();

        $this->buttonList->add('delete', [
            'label' => __('Delete'),
            'class' => 'delete',
            'onclick' => sprintf("setLocation('%s')", $this->getUrl('smcstylus_blog/author/delete', [
                'id' => $this->record()?->getId(),
                '_current' => true,
                'back' => 'edit',
            ])),
        ], -101);
    }

    protected function headingFor(AbstractModel $record): Phrase
    {
        return __("Edit Author '%1'", $this->escapeHtml($record->getName()));
    }

    protected function newHeading(): Phrase
    {
        return __('New Author');
    }

}
