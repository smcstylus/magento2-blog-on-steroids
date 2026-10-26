<?php
/**
 * SMCstylus_Blog – Block: the comment editor.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Comment;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Phrase;
use SMCstylus\Blog\Block\Adminhtml\RecordEdit;

/**
 * Comments are written on the storefront, so the editor has no reset and its
 * form always posts back to the comment it shows.
 */
class Edit extends RecordEdit
{
    protected const KIND = 'comment';

    protected function _construct()
    {
        parent::_construct();
        $this->buttonList->update('save', 'label', 'Save Comment');
        $this->buttonList->remove('reset');
    }

    protected function headingFor(AbstractModel $record): Phrase
    {
        return __('Edit Comment');
    }

    protected function newHeading(): Phrase
    {
        return __('New Comment');
    }

    public function getFormActionUrl()
    {
        $id = $this->record()?->getId();

        return $id ? $this->getUrl('*/*/save', ['id' => $id]) : parent::getFormActionUrl();
    }
}
