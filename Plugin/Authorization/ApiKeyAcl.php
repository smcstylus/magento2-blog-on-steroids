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

namespace SMCstylus\Blog\Plugin\Authorization;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Plugin that grants ACL access to API key authenticated users.
 *
 * When the current user is identified by ApiKeyUserContext (user_id = 0, user_type = admin),
 * this plugin bypasses the standard role-based ACL check and grants access — to every
 * resource, or only to SMCstylus_Blog resources when the restrict setting is enabled.
 */
class ApiKeyAcl
{
    private const CONFIG_PATH_RESTRICT_ACL = 'smcblog/advanced/api_restrict_acl';

    /**
     * @var UserContextInterface
     */
    private UserContextInterface $userContext;

    /**
     * @var ScopeConfigInterface
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @param UserContextInterface $userContext
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        UserContextInterface $userContext,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->userContext = $userContext;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Decides what an API key may reach.
     *
     * This answers for the API key user itself and never delegates, which is
     * the whole point. `user_id = 0` is not a free sentinel in Magento: every
     * role group row in `authorization_role` is stored with `user_id = 0` and
     * `user_type = 2`, so Magento's own role lookup for this context finds the
     * first of them - Administrators - and grants everything. Falling through
     * to that check therefore allowed more than the branch above it was trying
     * to avoid, and "Restrict API Key to Blog Resources" was inert: the key
     * opened the whole admin API, customers and orders included, with the
     * setting switched on.
     *
     * @param PolicyInterface $subject
     * @param callable $proceed
     * @param string $resource
     * @param string|null $privilege
     * @return bool
     */
    public function aroundIsAllowed(
        $subject,
        callable $proceed,
        $resource,
        $privilege = null
    ): bool {
        if ($this->isApiKeyUser()) {
            // Unrestricted is what the setting's own description promises:
            // "full admin access" when it is switched off.
            if (!$this->scopeConfig->isSetFlag(self::CONFIG_PATH_RESTRICT_ACL)) {
                return true;
            }

            return str_starts_with((string)$resource, 'SMCstylus_Blog::');
        }

        return $proceed($resource, $privilege);
    }

    /**
     * Whether the request was identified by the blog's API key.
     *
     * @return bool
     */
    private function isApiKeyUser(): bool
    {
        return $this->userContext->getUserType() === UserContextInterface::USER_TYPE_ADMIN
            && $this->userContext->getUserId() === 0;
    }
}
