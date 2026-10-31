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

namespace SMCstylus\Blog\Observer;

use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use SMCstylus\Blog\Model\StaffMark;

/**
 * Admin sign-in (forced) and any later admin page of a session that has not
 * been marked yet: the browser stops counting as a blog reader.
 */
class MarkStaffBrowser implements ObserverInterface
{
    public function __construct(
        private readonly StaffMark $staffMark,
        private readonly Session $session
    ) {
    }

    public function execute(Observer $observer): void
    {
        if ($observer->getEvent()->getName() === 'backend_auth_user_login_success') {
            $this->staffMark->run(true);
        } elseif ($this->session->isLoggedIn()) {
            $this->staffMark->run();
        }
    }
}
