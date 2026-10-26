<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Index.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\History;

use Magento\Backend\App\Action;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;

/**
 * Class Index
 * @package SMCstylus\Blog\Controller\Adminhtml\History
 */
class Index extends Action
{
    /**
     * Without it, any admin user could reach this, blog rights or not.
     */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';


    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        // Revisions are listed on their post's page; there is no page of their own.
        return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/post/');
    }
}
