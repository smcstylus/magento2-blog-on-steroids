<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Edit.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Comment;

use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\BuildsAdminPage;
use SMCstylus\Blog\Controller\Adminhtml\Comment;
use SMCstylus\Blog\Model\CommentFactory;
use Magento\Backend\App\Action\Context;

/**
 * Class Edit
 * @package SMCstylus\Blog\Controller\Adminhtml\Comment
 */
class Edit extends Comment
{
    use BuildsAdminPage;

    /**
     * Edit constructor.
     *
     * @param PageFactory $pageFactory
     * @param CommentFactory $commentFactory
     * @param Registry $coreRegistry
     * @param Context $context
     */
    public function __construct(
        PageFactory $pageFactory,
        CommentFactory $commentFactory,
        Registry $coreRegistry,
        Context $context
    ) {
        parent::__construct($commentFactory, $coreRegistry, $context);

        $this->resultPageFactory = $pageFactory;
    }

    /**
     * The comment edit form. Comments have no section title of their own, so
     * only the record title is set.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $comment = $this->initComment();
        if (!$comment) {
            return $this->missingRecordRedirect();
        }

        $data = $this->_session->getData('smcstylus_blog_comment_data', true);
        if (!empty($data)) {
            // Laid over the record as loaded, not in place of it: setData()
            // dropped every field the form had not resent, the id among them.
            $comment->addData($data);
        }

        $this->coreRegistry->register('smcstylus_blog_comment', $comment);

        return $this->adminPage('SMCstylus_Blog::comment', null, __('Edit Comment'));
    }
}
