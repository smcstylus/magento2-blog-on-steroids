<?php
/**
 * SMCstylus_Blog – Admin: remove a revoked key's record.
 *
 * Only a revoked key may be removed. Removing an active one would stop it
 * working without leaving any trace that it had existed.
 *
 * Reached by POST rather than by a link. It changes state, so a link would
 * let anything that can make an administrator's browser follow a url do this
 * on their behalf; a post carries the form key, which Magento checks.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Apikey;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Class Delete
 * @package SMCstylus\Blog\Controller\Adminhtml\Apikey
 */
class Delete extends AbstractApikey implements HttpPostActionInterface
{
    /**
     * @return Redirect
     */
    public function execute()
    {
        $key = $this->loadRequestedKey();

        if (!$key) {
            return $this->backToList();
        }

        if (!$key->getRevokedAt()) {
            $this->messageManager->addErrorMessage(
                __('Revoke the key "%1" first. Removing an active key would stop it working with nothing to show why.', $key->getLabel())
            );

            return $this->backToList();
        }

        try {
            $label = $key->getLabel();
            $key->delete();

            $this->messageManager->addSuccessMessage(__('The record of "%1" was removed.', $label));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('The record could not be removed.'));
            $this->_objectManager->get(\SMCstylus\MainCore\Logger\LoggerManager::class)
                ->getForModule('SMCstylus_Blog')->critical($e->getMessage(), ['exception' => $e]);
        }

        return $this->backToList();
    }
}
