<?php
/**
 * SMCstylus_Blog – deleting one record from the admin.
 *
 * Seven Delete controllers carried the same twenty lines, and their copies
 * shared two faults:
 *
 *  - an id that named nothing still reported success: `load()` returns an
 *    empty model rather than failing, `delete()` on it removes nothing, and
 *    "The Tag has been deleted." went up regardless;
 *  - the category's version also walked the tree itself, matching
 *    descendants with `path LIKE '1/2%'` - which takes category 20 along with
 *    category 2 - and guarded the root with `$id !== 1` against a request
 *    value that is always a string, so the guard never held. The category
 *    resource already removes a branch, and matches it on `'1/2/%'`.
 *
 * Each controller now names its record, its two messages and, where there is
 * one, the reason a record must stay.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml;

use Exception;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Phrase;

trait DeletesRecord
{
    /**
     * @param AbstractModel $record the record the request named, loaded
     * @param Phrase $deleted what to say once it is gone
     * @param Phrase $missing what to say when there was nothing to delete
     * @param Phrase|null $refusal why it must stay, if it must
     * @param string $afterwards where to go once it is gone
     * @param array $afterwardsParams
     */
    private function deleteRecord(
        AbstractModel $record,
        Phrase $deleted,
        Phrase $missing,
        ?Phrase $refusal = null,
        string $afterwards = 'smcstylus_blog/*/',
        array $afterwardsParams = []
    ): Redirect {
        $redirect = $this->resultRedirectFactory->create();

        if (!$record->getId()) {
            $this->messageManager->addErrorMessage($missing);

            return $redirect->setPath($afterwards, $afterwardsParams);
        }

        if ($refusal !== null) {
            $this->messageManager->addErrorMessage($refusal);

            return $redirect->setPath('smcstylus_blog/*/edit', ['id' => $record->getId()]);
        }

        try {
            $record->delete();
            $this->messageManager->addSuccessMessage($deleted);
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $redirect->setPath('smcstylus_blog/*/edit', ['id' => $record->getId()]);
        }

        return $redirect->setPath($afterwards, $afterwardsParams);
    }
}
