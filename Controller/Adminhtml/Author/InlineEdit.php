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

namespace SMCstylus\Blog\Controller\Adminhtml\Author;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\Blog\Controller\Adminhtml\AbstractInlineEdit;
use SMCstylus\Blog\Model\Author;
use SMCstylus\Blog\Model\AuthorFactory;

/**
 * Class InlineEdit
 * @package SMCstylus\Blog\Controller\Adminhtml\Author
 */
class InlineEdit extends AbstractInlineEdit
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::author';

    /**
     * Author Factory
     *
     * @var AuthorFactory
     */
    public $authorFactory;

    /**
     * InlineEdit constructor.
     *
     * The factory argument keeps its original `$postFactory` name so that any
     * caller passing it by name is unaffected.
     *
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param AuthorFactory $postFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        AuthorFactory $postFactory
    ) {
        parent::__construct($context, $jsonFactory);

        $this->authorFactory = $postFactory;
    }

    /**
     * @param mixed $recordId
     *
     * @return Author
     */
    protected function loadRecord($recordId)
    {
        return $this->authorFactory->create()->load($recordId);
    }

    /**
     * @param mixed $record
     * @param mixed $errorText
     *
     * @return string
     */
    protected function failureNotice($record, $errorText): string
    {
        return $this->getErrorWithAuthorId($record, $errorText);
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    protected function genericFailure()
    {
        return __('Something went wrong while saving the Author.');
    }

    /**
     * @param Author $author
     * @param string $errorText
     *
     * @return string
     */
    public function getErrorWithAuthorId(Author $author, $errorText)
    {
        return '[Author ID: ' . $author->getId() . '] ' . $errorText;
    }
}
