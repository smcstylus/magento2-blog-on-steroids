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

namespace SMCstylus\Blog\Controller\Traffic;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\ViewCounting;

/**
 * Marks this browser as the store's own, so its visits do not count as post
 * views - or, with `undo`, counts it again. Opened from the admin's link.
 * Anyone may open it: all it can do is leave their own views uncounted.
 */
class Exclude implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly CookieManagerInterface $cookies,
        private readonly CookieMetadataFactory $cookieMetadata,
        private readonly RedirectFactory $redirectFactory,
        private readonly ManagerInterface $messages,
        private readonly Data $helper
    ) {
    }

    public function execute()
    {
        $metadata = $this->cookieMetadata->createPublicCookieMetadata()->setPath('/')->setHttpOnly(true);

        if ($this->request->getParam('undo')) {
            $this->cookies->deleteCookie(ViewCounting::COOKIE, $metadata);
            $this->messages->addSuccessMessage(__('This browser counts post views again.'));
        } else {
            $this->cookies->setPublicCookie(ViewCounting::COOKIE, '1', $metadata->setDuration(5 * 365 * 86400));
            $this->messages->addSuccessMessage(__('Your visits from this browser no longer count as post views.'));
        }

        return $this->redirectFactory->create()->setUrl($this->helper->getBlogUrl(''));
    }
}
