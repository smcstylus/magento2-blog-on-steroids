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

namespace SMCstylus\Blog\Controller\Adminhtml\Author;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\Author;
use SMCstylus\Blog\Controller\Adminhtml\BuildsAdminPage;
use SMCstylus\Blog\Model\AuthorFactory;

/**
 * Class Edit
 * @package SMCstylus\Blog\Controller\Adminhtml\Author
 */
class Edit extends Author
{
    use BuildsAdminPage;

    /**
     * Edit constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param AuthorFactory $authorFactory
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        AuthorFactory $authorFactory,
        PageFactory $resultPageFactory
    ) {
        parent::__construct($context, $registry, $authorFactory);

        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * The author edit form. Stashed data is merged rather than replacing the
     * record, so fields the form does not carry survive a failed save.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $author = $this->initAuthor();
        if (!$author) {
            return $this->missingRecordRedirect();
        }

        $data = $this->_session->getData('smcstylus_blog_author_data', true);
        if (!empty($data)) {
            $author->addData($data);
        }

        $this->coreRegistry->register('smcstylus_blog_author', $author);

        $title = $author->getId() ? $author->getName() : __('SMCstylus Blog on Steroids | New Author');

        return $this->adminPage('SMCstylus_Blog::author', __('Author Management'), $title);
    }
}
