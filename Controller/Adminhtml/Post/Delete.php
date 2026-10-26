<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Delete.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use SMCstylus\Blog\Controller\Adminhtml\Post;

/**
 * Class Delete
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class Delete extends Post
{
    use \SMCstylus\Blog\Controller\Adminhtml\DeletesRecord;

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        return $this->deleteRecord(
            $this->postFactory->create()->load((int)$this->getRequest()->getParam('id')),
            __('The Post has been deleted.'),
            __('Post to delete was not found.')
        );
    }
}
