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

namespace SMCstylus\Blog\Controller\Adminhtml\Topic;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\Blog\Controller\Adminhtml\AbstractInlineEdit;
use SMCstylus\Blog\Model\Topic;
use SMCstylus\Blog\Model\TopicFactory;

/**
 * Class InlineEdit
 * @package SMCstylus\Blog\Controller\Adminhtml\Topic
 */
class InlineEdit extends AbstractInlineEdit
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::topic';

    /**
     * Topic Factory
     *
     * @var TopicFactory
     */
    public $topicFactory;

    /**
     * InlineEdit constructor.
     *
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param TopicFactory $topicFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        TopicFactory $topicFactory
    ) {
        parent::__construct($context, $jsonFactory);

        $this->topicFactory = $topicFactory;
    }

    /**
     * @param mixed $recordId
     *
     * @return Topic
     */
    protected function loadRecord($recordId)
    {
        return $this->topicFactory->create()->load($recordId);
    }

    /**
     * @param mixed $record
     * @param mixed $errorText
     *
     * @return string
     */
    protected function failureNotice($record, $errorText): string
    {
        return $this->getErrorWithTopicId($record, $errorText);
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    protected function genericFailure()
    {
        return __('Something went wrong while saving the Topic.');
    }

    /**
     * @param Topic $topic
     * @param string $errorText
     *
     * @return string
     */
    public function getErrorWithTopicId(Topic $topic, $errorText)
    {
        return '[Topic ID: ' . $topic->getId() . '] ' . $errorText;
    }
}
