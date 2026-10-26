<?php
/**
 * SMCstylus_Blog – who may change a post from the storefront.
 *
 * `post/manage` and `post/deletepost` took a post id from the request and
 * acted on it. Their only check was `getCurrentAuthor()`, which answers an
 * empty record - truthy - for any logged-in customer, author or not: any
 * customer could delete or overwrite any post on the blog, the shop's own
 * included, whatever the settings said about customer authors.
 *
 * A customer acts here only with an approved author record of their own, and
 * only on posts that record wrote.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Concern;

use Magento\Framework\Phrase;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Author;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;
use SMCstylus\Blog\Model\Post;

trait ActsForCustomerAuthor
{
    /**
     * The approved author record of the customer making the request, or null.
     */
    private function customerAuthor(): ?Author
    {
        $this->_helperBlog->setCustomerContextId();

        if (!$this->_helperBlog->isEnabled() || !$this->_helperBlog->getConfigGeneral('customer_approve')
            || !$this->_helperBlog->getCustomerIdByContext()) {
            return null;
        }

        $author = $this->_helperBlog->getCurrentAuthor();

        return $author instanceof Author
            && $author->getId()
            && (string)$author->getStatus() === AuthorStatus::APPROVED ? $author : null;
    }

    private function wrote(Author $author, Post $post): bool
    {
        return $post->getId() && (int)$post->getAuthorId() === (int)$author->getId();
    }

    /**
     * The json the storefront scripts read: `status` 1 or 0, and why.
     */
    private function answer(int $status, ?Phrase $message = null, array $more = [])
    {
        if ($message !== null) {
            $status ? $this->messageManager->addSuccessMessage($message) : $this->messageManager->addErrorMessage($message);
        }

        return $this->getResponse()->representJson(Data::jsonEncode(
            ['status' => $status] + ($message !== null ? ['message' => (string)$message] : []) + $more
        ));
    }
}
