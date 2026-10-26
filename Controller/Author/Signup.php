<?php
/**
 * SMCstylus_Blog – Controller: the page where a customer asks to become an author.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Author;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Concern\ServesAuthorArea;
use SMCstylus\Blog\Helper\Data;

/**
 * Shown to a logged-in customer with no author record, while the settings
 * let customers ask; an author goes to their information instead.
 */
class Signup extends Action
{
    use ServesAuthorArea;

    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * @var Data
     */
    private $_helperBlog;

    public function __construct(Context $context, PageFactory $resultPageFactory, Data $helperData)
    {
        $this->resultPageFactory = $resultPageFactory;
        $this->_helperBlog = $helperData;

        parent::__construct($context);
    }

    public function execute()
    {
        $author = $this->loggedInAuthor();
        $redirect = $this->resultRedirectFactory->create();

        if ($author !== null && $author->getId()) {
            return $redirect->setPath('smcstylus_blog/author/information');
        }

        if ($author === null || !$this->_helperBlog->getConfigGeneral('customer_approve')) {
            return $redirect->setPath('customer/account');
        }

        return $this->page(__('Become an Author'));
    }
}
