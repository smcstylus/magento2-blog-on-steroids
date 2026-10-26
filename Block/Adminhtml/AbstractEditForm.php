<?php
/**
 * SMCstylus_Blog – Block: shared base for the admin edit forms.
 *
 * Posts, categories, tags, topics, authors and comments are all edited through
 * the same outer form: one container posting to the screen's own action, able
 * to carry a file because most of these records have an image. Five blocks
 * each held an identical copy of that; this base holds it once, and a subclass
 * that needs different attributes overrides `formAttributes()` rather than
 * rebuilding the form.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml;

use Magento\Backend\Block\Widget\Form\Generic;

/**
 * Class AbstractEditForm
 * @package SMCstylus\Blog\Block\Adminhtml
 */
abstract class AbstractEditForm extends Generic
{
    /**
     * Builds the outer form and hands back to Magento to fill it.
     *
     * @return Generic
     */
    protected function _prepareForm()
    {
        $form = $this->_formFactory->create(['data' => $this->formAttributes()]);
        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * The attributes the edit form is built with. `multipart/form-data` is the
     * default because these records carry uploads.
     *
     * @return array
     */
    protected function formAttributes(): array
    {
        return [
            'id' => 'edit_form',
            'action' => $this->getData('action'),
            'method' => 'post',
            'enctype' => 'multipart/form-data'
        ];
    }
}
