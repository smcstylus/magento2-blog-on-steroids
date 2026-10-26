<?php
/**
 * SMCstylus_Blog – Admin: revoke one REST API key.
 *
 * Revoking is kept rather than deleting, so the record of what existed, who
 * made it and when it was last used survives the key itself.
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

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Model\ApiKeyFactory;

/**
 * Class Revoke
 * @package SMCstylus\Blog\Controller\Adminhtml\Apikey
 */
class Revoke extends AbstractApikey implements HttpPostActionInterface
{
    /**
     * @var DateTime
     */
    private $date;

    /**
     * @param Context $context
     * @param ApiKeyFactory $apiKeyFactory
     * @param DateTime $date
     */
    public function __construct(
        Context $context,
        ApiKeyFactory $apiKeyFactory,
        DateTime $date
    ) {
        $this->date = $date;

        parent::__construct($context, $apiKeyFactory);
    }

    /**
     * @return Redirect
     */
    public function execute()
    {
        $key = $this->loadRequestedKey();

        if (!$key) {
            return $this->backToList();
        }

        if ($key->getRevokedAt()) {
            $this->messageManager->addNoticeMessage(__('The key "%1" was already revoked.', $key->getLabel()));

            return $this->backToList();
        }

        try {
            $key->setRevokedAt($this->date->gmtDate())->save();

            $this->messageManager->addSuccessMessage(
                __('The key "%1" was revoked and stops working immediately.', $key->getLabel())
            );
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('The key could not be revoked.'));
            $this->_objectManager->get(\SMCstylus\MainCore\Logger\LoggerManager::class)
                ->getForModule('SMCstylus_Blog')->critical($e->getMessage(), ['exception' => $e]);
        }

        return $this->backToList();
    }
}
