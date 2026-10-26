<?php
/**
 * SMCstylus_Blog – previewing one revision of a post.
 *
 * The History tab in the admin offers a Preview beside each revision, and
 * that link points at the storefront, because a revision is only worth
 * looking at rendered in the real theme.
 *
 * Which makes this a public address holding private text. It used to take the
 * `historyId` from the query string and render it, and `historyId` counts
 * upwards: anyone could walk it and read every revision of every post on the
 * site - drafts, paragraphs that were taken out again, anything an author
 * wrote and thought better of. The one check, that the post the revision
 * belongs to is enabled, says nothing about whether the revision itself was
 * ever meant to be seen.
 *
 * A link now carries a short proof that the admin issued it, which cannot be
 * computed from outside and cannot be moved to another revision. Without one
 * the route answers as though it does not exist.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Post;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Helper\Data as HelperBlog;
use SMCstylus\Blog\Model\Post\PreviewToken;

class Preview extends Action
{
    public function __construct(
        Context $context,
        private readonly ForwardFactory $resultForwardFactory,
        private readonly HelperBlog $helperBlog,
        private readonly PageFactory $resultPageFactory,
        private readonly PreviewToken $previewToken,
        private readonly JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
    }

    /**
     * @return ResultInterface|Page
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function execute()
    {
        $historyId = (int)$this->getRequest()->getParam('historyId');
        $postId = (int)$this->getRequest()->getParam('id');
        $token = (string)$this->getRequest()->getParam('token', '');

        if (!$historyId || !$postId || !$this->previewToken->isValid($postId, $historyId, $token)) {
            return $this->notFound();
        }

        $history = $this->helperBlog->getFactoryByType(Data::TYPE_HISTORY)->create()->load($historyId);

        // The id in the link and the id on the revision have to agree. They
        // are signed together, so they always will unless the revision has
        // since been moved or removed.
        if (!$history->getId() || (int)$history->getPostId() !== $postId) {
            return $this->notFound();
        }

        $post = $this->helperBlog->getFactoryByType(Data::TYPE_POST)->create()->load($postId);

        if (!$post->getId()) {
            return $this->notFound();
        }

        $post->addData($this->prepareData($history));

        if (!$post->getEnabled() || !$this->helperBlog->checkStore($post)) {
            return $this->notFound();
        }

        // A preview renders the same template as the post, comment form and
        // all, and `comment.js` posts to whatever address it is on - so a
        // comment written while previewing used to be saved against the live
        // post. A preview is for looking at. The refusal is json because that
        // is what the script asked for; a page would reach it as unparseable
        // html and fail with nothing to show the reader.
        if ($this->getRequest()->isAjax()) {
            return $this->resultJsonFactory->create()->setData([
                'status' => 'error',
                'error' => (string)__('This is a preview. Comments can only be left on the published post.'),
            ]);
        }

        $this->helperBlog->setCustomerContextId();

        // The page the layout is set on is the page that gets returned. It
        // was configured and then thrown away: a second, unconfigured page
        // was built and returned in its place, so a post asking for a
        // particular layout was previewed in whatever the default was.
        $page = $this->resultPageFactory->create();
        $page->getConfig()->setPageLayout(
            $post->getLayout() === 'empty' ? $this->helperBlog->getSidebarLayout() : $post->getLayout()
        );

        return $page;
    }

    /**
     * What a revision carries that belongs to the post rather than to it.
     *
     * The relations are left to the post: a revision stores them as a list of
     * ids in a text column, which is not what the post model holds them in,
     * so copying them across replaces the real relations with something the
     * templates cannot read.
     *
     * @param \Magento\Framework\Model\AbstractModel $history
     */
    private function prepareData($history): array
    {
        return array_diff_key($history->getData(), array_flip([
            'post_id', 'history_id',
            'category_ids', 'tag_ids', 'topic_ids', 'product_ids',
            'categories_ids', 'tags_ids', 'topics_ids',
        ]));
    }

    /**
     * The same answer for a link that was never issued, a revision that is
     * gone and a post that is not visible: anything else would say which.
     */
    private function notFound(): ResultInterface
    {
        return $this->resultForwardFactory->create()->forward('noroute');
    }
}
