<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Save.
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
 * Class Save
 * @package SMCstylus\Blog\Controller\Adminhtml\Comment
 */
class Save extends Comment
{
    use \SMCstylus\Blog\Controller\Adminhtml\SavesFromAdmin;

    /**
     * @return Redirect
     */
    public function execute()
    {
        $data = $this->getRequest()->getPost('comment');

        if (!$data) {
            return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/*/');
        }

        $comment = $this->initComment();
        $this->prepareData($comment, $data);

        // Announced once the comment is saved, as the storefront does.
        return $this->saveFromForm(
            $comment,
            $data,
            'comment',
            __('The comment has been saved.'),
            __('Something went wrong while saving the Comment.'),
            fn($saved) => $this->_eventManager->dispatch('blog_post_comment', ['comment_data' => $saved])
        );
    }

    /**
     * @param $comment
     * @param array $data
     *
     * @return $this
     */
    protected function prepareData($comment, $data = [])
    {
        $comment->addData($data);

        return $this;
    }
}
