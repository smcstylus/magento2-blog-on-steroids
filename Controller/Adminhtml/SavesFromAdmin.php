<?php
/**
 * SMCstylus_Blog – saving a record from the admin.
 *
 * Five Save controllers - tag, topic, category, author, comment - each
 * carried the same thirty lines for the edit form, and the first three the
 * same thirty again for the "new tag / topic / category" modal on the post
 * form. The copies had drifted: topic's replaced the loaded record's data
 * with `setData()` where the others merged it with `addData()`, so a save
 * that did not resend the id created a second topic instead of changing the
 * first; and topic's never announced `smcstylus_blog_topic_prepare_save`,
 * which every other one did for its own record.
 *
 * Each controller now prepares its record - the part that is its own - and
 * hands it here to be saved and answered for.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml;

use Exception;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Phrase;

trait SavesFromAdmin
{
    /**
     * What the modal submitted: its fields arrive under `data`, store views
     * as an array the column keeps as a comma-separated list, and a term made
     * there is switched on unless the modal said otherwise.
     */
    private function modalData(): array
    {
        $posted = (array)$this->getRequest()->getPostValue();
        $data = (array)($posted['data'] ?? $posted);

        if (isset($data['store_ids']) && is_array($data['store_ids'])) {
            $data['store_ids'] = implode(',', $data['store_ids']);
        }

        $data += ['enabled' => 1];

        return $data;
    }

    /**
     * Saves a record the modal made and answers in the json it reads: the
     * messages to show, whether any of them is an error, and the record.
     */
    private function saveFromModal(AbstractModel $record, Phrase $saved, Phrase $failed, array $alsoAnswer = []): Json
    {
        try {
            $record->save();
            $this->messageManager->addSuccessMessage($saved);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->_objectManager->get(\SMCstylus\MainCore\Logger\LoggerManager::class)
                ->getForModule('SMCstylus_Blog')->critical($e->getMessage(), ['exception' => $e]);
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($failed);
            $this->_objectManager->get(\SMCstylus\MainCore\Logger\LoggerManager::class)
                ->getForModule('SMCstylus_Blog')->critical($e->getMessage(), ['exception' => $e]);
        }

        $messages = $this->messageManager->getMessages(true);

        // Read back so the answer carries what the database settled on.
        if ($record->getId()) {
            $record->load($record->getId());
        }

        return $this->resultJsonFactory->create()->setData([
            'messages' => $this->layoutFactory->create()->getMessagesBlock()->setMessages($messages)->getGroupedHtml(),
            'error' => (bool)$messages->getCountByType(MessageInterface::TYPE_ERROR),
            // The key is `category` for all three: it is what the modal script reads.
            'category' => array_merge($record->toArray(), [
                'entity_id' => $record->getId(),
                'is_active' => $record->getEnabled(),
            ], $alsoAnswer),
        ]);
    }

    /**
     * Saves a record from its edit form, then goes back to the grid - or
     * stays on the form for "Save and Continue", and after a failure, with
     * what was typed kept so it need not be typed again.
     *
     * @param string $kind the record's name in the session key and the event
     * @param callable|null $afterSave anything that needs the saved record
     */
    private function saveFromForm(
        AbstractModel $record,
        array $submitted,
        string $kind,
        Phrase $saved,
        Phrase $failed,
        ?callable $afterSave = null
    ): Redirect {
        $redirect = $this->resultRedirectFactory->create();
        $sessionKey = "smcstylus_blog_{$kind}_data";

        $this->_eventManager->dispatch(
            "smcstylus_blog_{$kind}_prepare_save",
            [$kind => $record, 'request' => $this->getRequest()]
        );

        try {
            $record->save();

            if ($afterSave !== null) {
                $afterSave($record);
            }

            $this->messageManager->addSuccessMessage($saved);
            $this->_getSession()->setData($sessionKey, false);

            return $this->getRequest()->getParam('back')
                ? $redirect->setPath('smcstylus_blog/*/edit', ['id' => $record->getId(), '_current' => true])
                : $redirect->setPath('smcstylus_blog/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (Exception $e) {
            $this->messageManager->addExceptionMessage($e, $failed);
        }

        $this->_getSession()->setData($sessionKey, $submitted);

        return $redirect->setPath('smcstylus_blog/*/edit', ['id' => $record->getId(), '_current' => true]);
    }
}
