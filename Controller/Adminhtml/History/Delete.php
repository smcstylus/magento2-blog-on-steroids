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

namespace SMCstylus\Blog\Controller\Adminhtml\History;

use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use SMCstylus\Blog\Controller\Adminhtml\History;

/**
 * Class Delete
 * @package SMCstylus\Blog\Controller\Adminhtml\History
 */
class Delete extends History
{
    use \SMCstylus\Blog\Controller\Adminhtml\DeletesRecord;

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        $history = $this->postHistoryFactory->create()->load((int)$this->getRequest()->getParam('id'));

        // A revision belongs to a post, so the way back is that post's page.
        return $this->deleteRecord(
            $history,
            __('The Post History has been deleted.'),
            __('Post History to delete was not found.'),
            null,
            $history->getPostId() ? 'smcstylus_blog/post/edit' : 'smcstylus_blog/post/index',
            $history->getPostId() ? ['id' => (int)$history->getPostId()] : []
        );
    }
}
