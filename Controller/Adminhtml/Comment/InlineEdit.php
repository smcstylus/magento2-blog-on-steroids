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

namespace SMCstylus\Blog\Controller\Adminhtml\Comment;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\Blog\Controller\Adminhtml\AbstractInlineEdit;
use SMCstylus\Blog\Model\Comment;
use SMCstylus\Blog\Model\CommentFactory;

/**
 * Class InlineEdit
 * @package SMCstylus\Blog\Controller\Adminhtml\Comment
 */
class InlineEdit extends AbstractInlineEdit
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::comment';

    /**
     * Comment Factory
     *
     * @var CommentFactory
     */
    public $commentFactory;

    /**
     * InlineEdit constructor.
     *
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param CommentFactory $commentFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        CommentFactory $commentFactory
    ) {
        parent::__construct($context, $jsonFactory);

        $this->commentFactory = $commentFactory;
    }

    /**
     * @param mixed $recordId
     *
     * @return Comment
     */
    protected function loadRecord($recordId)
    {
        return $this->commentFactory->create()->load($recordId);
    }

    /**
     * @param mixed $record
     * @param mixed $errorText
     *
     * @return string
     */
    protected function failureNotice($record, $errorText): string
    {
        return $this->getErrorWithCommentId($record, $errorText);
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    protected function genericFailure()
    {
        return __('Something went wrong while saving the Comment.');
    }

    /**
     * @param Comment $comment
     * @param string $errorText
     *
     * @return string
     */
    public function getErrorWithCommentId(Comment $comment, $errorText)
    {
        return '[Comment ID: ' . $comment->getId() . '] ' . $errorText;
    }
}
