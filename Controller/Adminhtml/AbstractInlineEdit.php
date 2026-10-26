<?php
/**
 * SMCstylus_Blog – Controller: shared base for admin grid inline editing.
 *
 * Inline editing posts a single row back from the grid. The five entities that
 * support it each carried the same twenty lines: refuse anything that is not an
 * Ajax request carrying rows, take the first row as the record to change, merge
 * and save it, and answer with a `{messages, error}` payload the grid
 * understands. This base owns that exchange; each entity supplies how to load
 * its record and how to word a failure.
 *
 * Wording is deliberately left to the subclasses, including where it is odd:
 * the author grid labels its failures "Post", which is preserved so this
 * refactor changes nothing an administrator sees.
 *
 *  • ACL-protected admin operations - each action declares its ADMIN_RESOURCE
 *  • Non-Ajax or empty submissions are rejected before anything is loaded
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use RuntimeException;

/**
 * Class AbstractInlineEdit
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class AbstractInlineEdit extends Action
{
    /**
     * Json Factory
     *
     * @var JsonFactory
     */
    public $jsonFactory;

    /**
     * AbstractInlineEdit constructor.
     *
     * @param Context $context
     * @param JsonFactory $jsonFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory
    ) {
        parent::__construct($context);

        $this->jsonFactory = $jsonFactory;
    }

    /**
     * Saves the single row the grid submitted.
     *
     * @return Json
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();
        $rows = $this->getRequest()->getParam('items', []);

        if (!$this->getRequest()->getParam('isAjax') || empty($rows)) {
            return $resultJson->setData([
                'messages' => [__('Please correct the data sent.')],
                'error' => true,
            ]);
        }

        $keys = array_keys($rows);
        $recordId = !empty($keys) ? (int)$keys[0] : '';
        $record = $this->loadRecord($recordId);

        $messages = [];
        $error = false;

        try {
            $record->addData($rows[$recordId])->save();
        } catch (LocalizedException | RuntimeException $e) {
            $messages[] = $this->failureNotice($record, $e->getMessage());
            $error = true;
        } catch (Exception $e) {
            $messages[] = $this->failureNotice($record, $this->genericFailure());
            $error = true;
        }

        return $resultJson->setData([
            'messages' => $messages,
            'error' => $error
        ]);
    }

    /**
     * The record the submitted row belongs to.
     *
     * @param mixed $recordId
     *
     * @return mixed
     */
    abstract protected function loadRecord($recordId);

    /**
     * One failure, worded for this entity and tagged with the record's id.
     *
     * @param mixed $record
     * @param mixed $errorText
     *
     * @return string
     */
    abstract protected function failureNotice($record, $errorText): string;

    /**
     * What to say when the cause is not something we can explain.
     *
     * @return mixed
     */
    abstract protected function genericFailure();
}
