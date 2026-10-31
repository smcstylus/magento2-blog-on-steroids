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

namespace SMCstylus\Blog\Model;

use Magento\Customer\Model\Session;
use Magento\Framework\Stdlib\CookieManagerInterface;

/**
 * Whether a view of a post counts. Not the blog's own people: a browser the
 * store's staff marked as theirs (automatically at admin sign-in, or by the
 * Don't Count My Views links), or a
 * signed-in customer who writes for the blog.
 */
class ViewCounting
{
    /** Set on a browser that should not count views. */
    public const COOKIE = 'smcstylus_blog_no_views';

    public function __construct(
        private readonly CookieManagerInterface $cookies,
        private readonly Session $customerSession,
        private readonly AuthorFactory $authorFactory
    ) {
    }

    public function counts(): bool
    {
        if ($this->cookies->getCookie(self::COOKIE)) {
            return false;
        }

        $customerId = (int)$this->customerSession->getCustomerId();

        return !$customerId || !$this->authorFactory->create()->getCollection()
            ->addFieldToFilter('customer_id', $customerId)
            ->getSize();
    }
}
