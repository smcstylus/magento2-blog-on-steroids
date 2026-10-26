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

namespace SMCstylus\Blog\Controller\Adminhtml\Comment;

use Magento\Framework\Controller\Result\Redirect;
use SMCstylus\Blog\Controller\Adminhtml\Comment;

/**
 * Class Delete
 * @package SMCstylus\Blog\Controller\Adminhtml\Comment
 */
class Delete extends Comment
{
    use \SMCstylus\Blog\Controller\Adminhtml\DeletesRecord;

    /**
     * @return Redirect
     */
    public function execute()
    {
        return $this->deleteRecord(
            $this->commentFactory->create()->load((int)$this->getRequest()->getParam('id')),
            __('The Comment has been deleted.'),
            __('Comment to delete was not found.')
        );
    }
}
