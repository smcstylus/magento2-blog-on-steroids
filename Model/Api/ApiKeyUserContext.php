<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Model\ResourceModel\ApiKey as ApiKeyResource;

/**
 * Identifies a request by the `X-Api-Key` header it carries.
 *
 * The key is looked up by digest among the keys that have not been revoked, so
 * nothing stored is ever compared against the key as sent and no key can be
 * read back out of the database. A match is recorded against that key, which
 * is what makes a leak traceable to one consumer.
 *
 * `getUserId()` answers zero for a key holder, which `Plugin\Authorization\
 * ApiKeyAcl` recognises. That is not a free number in Magento - every role
 * group row is stored against user id zero - so that plugin must decide for
 * this context itself and never delegate.
 */
class ApiKeyUserContext implements UserContextInterface
{

    /**
     * @var RequestInterface
     */
    private RequestInterface $request;

    /**
     * @var ApiKeyResource
     */
    private ApiKeyResource $apiKeyResource;

    /**
     * @var DateTime
     */
    private DateTime $date;

    private ScopeConfigInterface $scopeConfig;

    /**
     * @var int|null
     */
    private ?int $userId = null;

    /**
     * @var int|null
     */
    private ?int $userType = null;

    /**
     * @var bool
     */
    private bool $isProcessed = false;

    /**
     * Which key authenticated this request, for anything that wants to say so.
     *
     * @var int|null
     */
    private ?int $keyId = null;

    /**
     * @param RequestInterface $request
     * @param ApiKeyResource $apiKeyResource
     * @param DateTime $date
     */
    public function __construct(
        RequestInterface $request,
        ApiKeyResource $apiKeyResource,
        DateTime $date,
        ?ScopeConfigInterface $scopeConfig = null
    ) {
        $this->request = $request;
        $this->apiKeyResource = $apiKeyResource;
        $this->date = $date;
        $this->scopeConfig = $scopeConfig ?? ObjectManager::getInstance()->get(ScopeConfigInterface::class);
    }

    /**
     * @inheritdoc
     */
    public function getUserId()
    {
        $this->processRequest();
        return $this->userId;
    }

    /**
     * @inheritdoc
     */
    public function getUserType()
    {
        $this->processRequest();
        return $this->userType;
    }

    /**
     * Validate X-Api-Key header against configured key
     */
    private function processRequest(): void
    {
        if ($this->isProcessed) {
            return;
        }

        $this->isProcessed = true;

        $apiKey = (string)$this->request->getHeader('X-Api-Key');

        if ($apiKey === '') {
            return;
        }

        // With the blog's API switched off a key is no credential at all. It
        // used to sign in regardless: the switch only hid the blog's own
        // routes, so with "Restrict API Key Access" off a key still reached
        // every other admin route - customers and orders included.
        if (!$this->scopeConfig->isSetFlag('smcblog/advanced/api_enabled')) {
            return;
        }

        $keyId = $this->apiKeyResource->findActiveIdByKey($apiKey);

        if ($keyId === null) {
            return;
        }

        $this->userType = self::USER_TYPE_ADMIN;
        $this->userId = 0;
        $this->keyId = $keyId;

        // So a key can be seen to be in use, and an unused one retired.
        $this->apiKeyResource->stampUsed($keyId, $this->date->gmtDate());
    }

    /**
     * @inheritdoc
     */
    public function _resetState(): void
    {
        $this->isProcessed = false;
        $this->userId = null;
        $this->userType = null;
        $this->keyId = null;
    }
}
