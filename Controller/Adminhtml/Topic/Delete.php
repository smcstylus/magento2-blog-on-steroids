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

namespace SMCstylus\Blog\Controller\Adminhtml\Topic;

use Magento\Framework\Controller\Result\Redirect;
use SMCstylus\Blog\Controller\Adminhtml\Topic;

/**
 * Class Delete
 * @package SMCstylus\Blog\Controller\Adminhtml\Topic
 */
class Delete extends Topic
{
    use \SMCstylus\Blog\Controller\Adminhtml\DeletesRecord;

    /**
     * @return Redirect
     */
    public function execute()
    {
        return $this->deleteRecord(
            $this->topicFactory->create()->load((int)$this->getRequest()->getParam('id')),
            __('The Topic has been deleted.'),
            __('Topic to delete was not found.')
        );
    }
}
