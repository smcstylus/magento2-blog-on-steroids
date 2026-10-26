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

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\Blog\Controller\Adminhtml\AbstractInlineEdit;
use SMCstylus\Blog\Model\Post;
use SMCstylus\Blog\Model\PostFactory;

/**
 * Class InlineEdit
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class InlineEdit extends AbstractInlineEdit
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /**
     * Post Factory
     *
     * @var PostFactory
     */
    public $postFactory;

    /**
     * InlineEdit constructor.
     *
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param PostFactory $postFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        PostFactory $postFactory
    ) {
        parent::__construct($context, $jsonFactory);

        $this->postFactory = $postFactory;
    }

    /**
     * @param mixed $recordId
     *
     * @return Post
     */
    protected function loadRecord($recordId)
    {
        return $this->postFactory->create()->load($recordId);
    }

    /**
     * @param mixed $record
     * @param mixed $errorText
     *
     * @return string
     */
    protected function failureNotice($record, $errorText): string
    {
        return $this->getErrorWithPostId($record, $errorText);
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    protected function genericFailure()
    {
        return __('Something went wrong while saving the Post.');
    }

    /**
     * @param Post $post
     * @param string $errorText
     *
     * @return string
     */
    public function getErrorWithPostId(Post $post, $errorText)
    {
        return '[Post ID: ' . $post->getId() . '] ' . $errorText;
    }
}
