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

namespace SMCstylus\Blog\Controller\Noviews;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use SMCstylus\Blog\Model\StaffMark;

/**
 * Target of the admin's hidden image: marks this browser as staff's when the
 * signed link is genuine (this host, not expired, valid signature), answers a
 * 1x1 gif; anything else is a bare 204 and no cookie.
 */
class Mark implements HttpGetActionInterface
{
    private const GIF = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResultFactory $resultFactory,
        private readonly StaffMark $staffMark
    ) {
    }

    public function execute()
    {
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $result->setHeader('Cache-Control', 'no-store, max-age=0', true);
        $host = strtolower((string)$this->request->getHttpHost(false));
        if (!$this->staffMark->isEnabled() || !$this->staffMark->isValid(
            $host,
            (int)$this->request->getParam('e'),
            (string)$this->request->getParam('s')
        )) {
            return $result->setHttpResponseCode(204);
        }
        // Set from another site's page: SameSite=None, which needs Secure; plain http can only try Lax
        $secure = $this->request->isSecure();
        $this->staffMark->setCookie('', $secure ? 'None' : 'Lax', $secure);
        $result->setHeader('Content-Type', 'image/gif', true);

        return $result->setContents(base64_decode(self::GIF));
    }
}
