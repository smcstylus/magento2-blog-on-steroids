<?php
/**
 * SMCstylus_Blog – Controller: a reader marks a post helpful or not.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Post;

use Exception;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\PostLike;
use SMCstylus\Blog\Model\PostLikeFactory;

/**
 * Records a reader's "helpful" or "not helpful" on a post, or takes it back.
 *
 * A logged-in customer's vote is found by who they are. A guest's - where the
 * settings let guests vote - by the id their cookie kept, honoured only for a
 * vote cast in the same session. Who was a guest used to be the request's
 * say, and any vote's id was taken at its word, so anyone could delete any
 * vote or turn it into theirs; and the settings were never asked whether
 * voting was on at all.
 */
class Review extends Action
{
    private const LIKE = '1';
    private const DISLIKE = '0';
    private const ASK = '3';

    /**
     * Session key: ids of the votes this guest cast.
     */
    private const GUEST_VOTES = 'smcstylus_blog_guest_votes';

    /**
     * @var Data
     */
    private $_helperBlog;

    /**
     * @var PostFactory
     */
    private $postFactory;

    /**
     * @var PostLikeFactory
     */
    private $postLikeFactory;

    /**
     * @var FormKeyValidator
     */
    private $formKeyValidator;

    /**
     * @var Session
     */
    private $session;

    public function __construct(
        Context $context,
        PostFactory $postFactory,
        PostLikeFactory $postLikeFactory,
        Data $helperData,
        FormKeyValidator $formKeyValidator,
        Session $session
    ) {
        $this->_helperBlog = $helperData;
        $this->postLikeFactory = $postLikeFactory;
        $this->postFactory = $postFactory;
        $this->formKeyValidator = $formKeyValidator;
        $this->session = $session;

        parent::__construct($context);
    }

    public function execute()
    {
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            return $this->answer(['status' => 0, 'message' => __('Invalid form key.')]);
        }

        $action = (string)$this->getRequest()->getParam('action');
        $post = $this->postFactory->create()->load((int)$this->getRequest()->getParam('post_id'));
        $customerId = (int)$this->_helperBlog->getCurrentUser();

        // The same test that shows the buttons: voting on, and this reader's
        // customer group - "NOT LOGGED IN" for a guest - among those allowed.
        if (!$this->_helperBlog->isEnabledReview()
            || !$post->getId()
            || !in_array($action, [self::LIKE, self::DISLIKE, self::ASK], true)
        ) {
            return $this->answer(['status' => 0, 'type' => $action]);
        }

        if ($action === self::ASK) {
            // Whether this customer has voted already; a guest's cookie knows.
            $mine = $customerId ? $this->customersVote($customerId, (int)$post->getId()) : null;

            return $this->answer([
                'status' => $mine ? 0 : 1,
                'action' => $mine ? $mine->getAction() : null,
                'type' => $action,
            ]);
        }

        $vote = $customerId
            ? ($this->customersVote($customerId, (int)$post->getId()) ?: $this->postLikeFactory->create())
            : $this->guestsVote((int)$post->getId());

        try {
            if ($vote->getId() && (string)$vote->getAction() === $action) {
                $vote->delete();
                $vote->setId(0);
            } else {
                $vote->addData(['post_id' => $post->getId(), 'action' => $action, 'customer_id' => $customerId])->save();

                if (!$customerId) {
                    $this->session->setData(
                        self::GUEST_VOTES,
                        array_unique(array_merge((array)$this->session->getData(self::GUEST_VOTES), [(int)$vote->getId()]))
                    );
                }
            }
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $this->answer(['status' => 0, 'type' => $action]);
        }

        return $this->answer([
            'status' => 1,
            'type' => $action,
            'sumLike' => $this->count((int)$post->getId(), self::LIKE),
            'sumDislike' => $this->count((int)$post->getId(), self::DISLIKE),
            'postLike' => $vote->getId(),
        ]);
    }

    private function customersVote(int $customerId, int $postId): ?PostLike
    {
        $vote = $this->postLikeFactory->create()->getCollection()
            ->addFieldToFilter('customer_id', $customerId)
            ->addFieldToFilter('post_id', $postId)
            ->getFirstItem();

        return $vote->getId() ? $vote : null;
    }

    /**
     * A guest's earlier vote on this post, if the id they sent is one they
     * cast in this session. Anything else starts a new vote.
     */
    /**
     * The vote this guest already cast on the post, found among the votes their
     * session has recorded, or a new one. It used to go by the vote id the page
     * sent back: a page that did not send it - reloaded, or any script of its
     * own - cast a new vote with every click, so one reader could like a post
     * as often as they pleased.
     */
    private function guestsVote(int $postId): PostLike
    {
        $mine = array_filter(array_map('intval', (array)$this->session->getData(self::GUEST_VOTES)));
        if ($mine) {
            $vote = $this->postLikeFactory->create()->getCollection()
                ->addFieldToFilter('like_id', ['in' => $mine])
                ->addFieldToFilter('post_id', $postId)
                ->addFieldToFilter('customer_id', 0)
                ->getFirstItem();
            if ($vote->getId()) {
                return $vote;
            }
        }

        return $this->postLikeFactory->create();
    }

    private function count(int $postId, string $action): int
    {
        return (int)$this->postLikeFactory->create()->getCollection()
            ->addFieldToFilter('post_id', $postId)
            ->addFieldToFilter('action', $action)
            ->getSize();
    }

    private function answer(array $answer)
    {
        return $this->getResponse()->representJson(Data::jsonEncode($answer));
    }
}
