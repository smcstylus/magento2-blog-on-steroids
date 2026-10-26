<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing InlineEdit.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Tag;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\Blog\Controller\Adminhtml\AbstractInlineEdit;
use SMCstylus\Blog\Model\Tag;
use SMCstylus\Blog\Model\TagFactory;

/**
 * Class InlineEdit
 * @package SMCstylus\Blog\Controller\Adminhtml\Tag
 */
class InlineEdit extends AbstractInlineEdit
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::tag';

    /**
     * Tag Factory
     *
     * @var TagFactory
     */
    public $tagFactory;

    /**
     * InlineEdit constructor.
     *
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param TagFactory $tagFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TagFactory $tagFactory
    ) {
        parent::__construct($context, $jsonFactory);

        $this->tagFactory = $tagFactory;
    }

    /**
     * @param mixed $recordId
     *
     * @return Tag
     */
    protected function loadRecord($recordId)
    {
        return $this->tagFactory->create()->load($recordId);
    }

    /**
     * @param mixed $record
     * @param mixed $errorText
     *
     * @return string
     */
    protected function failureNotice($record, $errorText): string
    {
        return $this->getErrorWithTagId($record, $errorText);
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    protected function genericFailure()
    {
        return __('Something went wrong while saving the Tag.');
    }

    /**
     * @param Tag $tag
     * @param string $errorText
     *
     * @return string
     */
    public function getErrorWithTagId(Tag $tag, $errorText)
    {
        return '[Tag ID: ' . $tag->getId() . '] ' . $errorText;
    }
}
