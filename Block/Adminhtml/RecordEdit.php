<?php
/**
 * SMCstylus_Blog – the frame around a record's edit form.
 *
 * The tag, topic, comment and author editors each had the same block around
 * their form: the record from the registry, a "Save and Continue Edit" button,
 * a heading that names the record. Each now says only what is its own.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Phrase;
use Magento\Framework\Registry;

abstract class RecordEdit extends Container
{
    /**
     * The record's name in `adminhtml_<kind>` and `smcstylus_blog_<kind>`.
     */
    protected const KIND = '';

    protected const CONTINUE_LABEL = 'Save and Continue Edit';

    /**
     * @var Registry
     */
    public $coreRegistry;

    public function __construct(Context $context, Registry $coreRegistry, array $data = [])
    {
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context, $data);
    }

    protected function _construct()
    {
        $this->_blockGroup = 'SMCstylus_Blog';
        $this->_controller = 'adminhtml_' . static::KIND;
        parent::_construct();

        $this->buttonList->add('save-and-continue', [
            'label' => __(static::CONTINUE_LABEL),
            'class' => 'save',
            'data_attribute' => [
                'mage-init' => ['button' => ['event' => 'saveAndContinueEdit', 'target' => '#edit_form']],
            ],
        ], -100);
    }

    /**
     * @return AbstractModel|null
     */
    protected function record()
    {
        return $this->coreRegistry->registry('smcstylus_blog_' . static::KIND);
    }

    public function getHeaderText()
    {
        $record = $this->record();

        return $record && $record->getId() ? $this->headingFor($record) : $this->newHeading();
    }

    abstract protected function headingFor(AbstractModel $record): Phrase;

    abstract protected function newHeading(): Phrase;
}
