<?php
/**
 * SMCstylus_Blog – the storefront pages of a customer author.
 *
 * Signup, the author's information and their posts each carried their own copy
 * of who may see them and where everyone else goes. The copies disagreed: the
 * posts page sent a customer with no author record to `post/signup`, which does
 * not exist, so they got a 404.
 *
 * The rule, once: the blog off or nobody logged in goes to the customer
 * account; a customer with no author record goes to signup; the rest see the
 * page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Concern;

use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\View\Result\Page;
use SMCstylus\Blog\Model\Author;
use SMCstylus\Blog\Model\Config\Source\SideBarLR;

trait ServesAuthorArea
{
    /**
     * The logged-in customer's author record - empty when they have none - or
     * null when the blog is off or nobody is logged in.
     */
    private function loggedInAuthor(): ?Author
    {
        $this->_helperBlog->setCustomerContextId();

        if (!$this->_helperBlog->isEnabled() || !$this->_helperBlog->getConfigGeneral('customer_approve')
            || !$this->_helperBlog->isEnabledAuthor()) {
            return null;
        }

        $author = $this->_helperBlog->getCurrentAuthor();

        return $author instanceof Author ? $author : null;
    }

    /**
     * A page for an author: their record registered for the blocks, or the
     * redirect that applies to everyone else.
     *
     * @param callable $title gets the author, gives the page title
     * @return Page|Redirect
     */
    private function authorPage(callable $title)
    {
        $author = $this->loggedInAuthor();
        $redirect = $this->resultRedirectFactory->create();

        if ($author === null) {
            return $redirect->setPath('customer/account');
        }

        if (!$author->getId()) {
            return $redirect->setPath('smcstylus_blog/author/signup');
        }

        $this->coreRegistry->register('smcstylus_author', $author);

        return $this->page($title($author));
    }

    private function page($title): Page
    {
        $page = $this->resultPageFactory->create();
        $page->getConfig()->setPageLayout(SideBarLR::LEFT);
        $page->getConfig()->getTitle()->set($title);

        return $page;
    }
}
