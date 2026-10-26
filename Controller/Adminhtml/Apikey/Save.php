<?php
/**
 * SMCstylus_Blog – Admin: generate a key, or rename and rotate one.
 *
 * A new key is shown once, here, and then only its first characters are ever
 * shown again - the digest is all that is stored, so there is nothing left to
 * show. Rotating a key keeps its name and its purpose and replaces what the
 * caller sends, which is what editing a key can mean when the key itself
 * cannot be read back.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Apikey;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Model\ApiKey;
use SMCstylus\Blog\Model\ApiKeyFactory;
use SMCstylus\Blog\Model\Config\Source\ApiKeyExpiry;

/**
 * Class Save
 * @package SMCstylus\Blog\Controller\Adminhtml\Apikey
 */
class Save extends AbstractApikey
{
    /**
     * @var ApiKeyExpiry
     */
    private $expiry;

    /**
     * @var Session
     */
    private $authSession;

    /**
     * @var DateTime
     */
    private $date;

    /**
     * @param Context $context
     * @param ApiKeyFactory $apiKeyFactory
     * @param ApiKeyExpiry $expiry
     * @param Session $authSession
     * @param DateTime $date
     */
    public function __construct(
        Context $context,
        ApiKeyFactory $apiKeyFactory,
        ApiKeyExpiry $expiry,
        Session $authSession,
        DateTime $date
    ) {
        $this->expiry = $expiry;
        $this->authSession = $authSession;
        $this->date = $date;

        parent::__construct($context, $apiKeyFactory);
    }

    /**
     * @return Redirect
     */
    public function execute()
    {
        if (!$this->getRequest()->isPost()) {
            return $this->backToList();
        }

        try {
            $keyId = (int)$this->getRequest()->getParam('key_id');
            $label = trim((string)$this->getRequest()->getParam('label'));
            $rotate = (bool)$this->getRequest()->getParam('rotate');

            if ($label === '') {
                throw new LocalizedException(__('Give the key a name, so it can be told apart from the others.'));
            }

            $key = $keyId ? $this->apiKeyFactory->create()->load($keyId) : $this->apiKeyFactory->create();

            if ($keyId && !$key->getId()) {
                throw new LocalizedException(__('That key no longer exists.'));
            }

            $key->setLabel($label);
            $key->setExpiresAt(
                $this->expiry->resolve(
                    $this->getRequest()->getParam('expires_in'),
                    $this->getRequest()->getParam('expires_on')
                )
            );

            // A brand new key always gets one; an existing one only when asked.
            $plain = null;

            if (!$keyId || $rotate) {
                $plain = ApiKey::generate();

                $key->setKeyHash(ApiKey::digest($plain));
                $key->setKeyPrefix(substr($plain, 0, ApiKey::PREFIX_LENGTH));
                $key->setKeySuffix(substr($plain, -ApiKey::SUFFIX_LENGTH));
                $key->setCreatedBy((string)$this->authSession->getUser()->getUserName());
                $key->setCreatedAt($this->date->gmtDate());
                $key->setRevokedAt(null);
            }

            $key->save();

            if ($plain === null) {
                $this->messageManager->addSuccessMessage(__('The key "%1" was updated.', $label));

                return $this->backToList();
            }

            // Carried in the session rather than the url: a key in a url ends
            // up in browser history and in the web server's access log.
            $this->_session->setData('smcstylus_blog_fresh_api_key', $plain);
            $this->_session->setData('smcstylus_blog_fresh_api_key_id', (int)$key->getId());

            return $this->resultRedirectFactory->create()->setPath('*/*/index');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('The key could not be saved.'));
            $this->_objectManager->get(\SMCstylus\MainCore\Logger\LoggerManager::class)
                ->getForModule('SMCstylus_Blog')->critical($e->getMessage(), ['exception' => $e]);
        }

        return $this->backToList();
    }
}
