<?php
/**
 * SMCstylus_Blog – Controller: Frontend controller for View.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Post;

use Exception;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Url as CustomerUrl;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Json\Helper\Data as JsonData;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Helper\Data as HelperBlog;
use SMCstylus\Blog\Model\CommentFactory;
use SMCstylus\Blog\Model\Config\Source\Comments\Status;
use SMCstylus\Blog\Model\Config\Source\Comments\Type;
use SMCstylus\Blog\Model\LikeFactory;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\ViewCounting;

/**
 * Class View
 * @package SMCstylus\Blog\Controller\Post
 */
class View extends Action
{
    use \SMCstylus\Blog\Controller\Concern\RendersBlogPage;

    const COMMENT = 1;
    const LIKE    = 2;


    /**
     * @var PageFactory
     */
    protected $resultPageFactory;

    /**
     * @var HelperBlog
     */
    protected $helperBlog;

    /**
     * @var AccountManagementInterface
     */
    protected $accountManagement;

    /**
     * @var CustomerUrl
     */
    protected $customerUrl;

    /**
     * @var Session
     */
    protected $session;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var JsonData
     */
    protected $jsonHelper;

    /**
     * @var CommentFactory
     */
    protected $cmtFactory;

    /**
     * @var LikeFactory
     */
    protected $likeFactory;

    /**
     * @var DateTime
     */
    protected $dateTime;

    /**
     * @var TimezoneInterface
     */
    protected $timeZone;

    /**
     * @var ForwardFactory
     */
    protected $resultForwardFactory;

    /**
     * @var PostFactory
     */
    protected $postFactory;

    /**
     * @var FormKeyValidator
     */
    protected $formKeyValidator;


    private ViewCounting $viewCounting;

    /**
     * View constructor.
     *
     * @param Context $context
     * @param ForwardFactory $resultForwardFactory
     * @param StoreManagerInterface $storeManager
     * @param JsonData $jsonHelper
     * @param CommentFactory $commentFactory
     * @param LikeFactory $likeFactory
     * @param DateTime $dateTime
     * @param TimezoneInterface $timezone
     * @param HelperBlog $helperBlog
     * @param PageFactory $resultPageFactory
     * @param AccountManagementInterface $accountManagement
     * @param CustomerUrl $customerUrl
     * @param Session $customerSession
     * @param PostFactory $postFactory
     */
    public function __construct(
        Context $context,
        ForwardFactory $resultForwardFactory,
        StoreManagerInterface $storeManager,
        JsonData $jsonHelper,
        CommentFactory $commentFactory,
        LikeFactory $likeFactory,
        DateTime $dateTime,
        TimezoneInterface $timezone,
        HelperBlog $helperBlog,
        PageFactory $resultPageFactory,
        AccountManagementInterface $accountManagement,
        CustomerUrl $customerUrl,
        Session $customerSession,
        PostFactory $postFactory,
        FormKeyValidator $formKeyValidator,
        ?ViewCounting $viewCounting = null
    ) {
        $this->viewCounting = $viewCounting ?? \Magento\Framework\App\ObjectManager::getInstance()->get(ViewCounting::class);
        $this->storeManager         = $storeManager;
        $this->helperBlog           = $helperBlog;
        $this->resultPageFactory    = $resultPageFactory;
        $this->accountManagement    = $accountManagement;
        $this->customerUrl          = $customerUrl;
        $this->session              = $customerSession;
        $this->timeZone             = $timezone;
        $this->resultForwardFactory = $resultForwardFactory;
        $this->jsonHelper           = $jsonHelper;
        $this->cmtFactory           = $commentFactory;
        $this->likeFactory          = $likeFactory;
        $this->dateTime             = $dateTime;
        $this->postFactory          = $postFactory;
        $this->formKeyValidator     = $formKeyValidator;

        parent::__construct($context);
    }

    /**
     * @return $this|ResponseInterface|ResultInterface|Page
     * @throws Exception
     */
    public function execute()
    {
        $id   = $this->getRequest()->getParam('id');
        $post = $this->helperBlog->getFactoryByType(Data::TYPE_POST)->create()->load($id);
        $this->helperBlog->setCustomerContextId();

        // Checked before the page is built: building it registers the post
        // view's layout, and a 404 answered after that rendered the post block
        // with no post in it.
        // A scheduled post is not there before its publish date; the admin's Preview still shows it.
        if ($post->getEnabled() !== '1' || !$this->helperBlog->checkStore($post) || !$this->helperBlog->isPublished($post)) {
            return $this->notFound();
        }

        $page       = $this->resultPageFactory->create();
        $pageLayout = ($post->getLayout() === 'empty') ? $this->helperBlog->getSidebarLayout() : $post->getLayout();
        $page->getConfig()->setPageLayout($pageLayout);

        // The page itself is served from the full-page cache, so a view is
        // counted by the beacon in post-traffic.js, never by the page render.
        if ($this->getRequest()->isAjax() && $this->getRequest()->getParam('track')) {
            // The post model owns this; the eight lines that used to sit here
            // were a second copy of it, and the copy the beacon actually ran.
            // Not the blog's own people: staff browsers and its authors.
            if ($this->viewCounting->counts()) {
                $post->updateViewTraffic();
            }

            return $this->getResponse()->representJson('{}');
        }

        if ($this->getRequest()->isAjax()) {
            return $this->getResponse()->representJson(
                $this->jsonHelper->jsonEncode($this->answerCommentForm($post))
            );
        }

        // The page configured with the post's own layout. A second, unconfigured
        // page used to be built and returned here instead, so a post that asked
        // for a particular layout was shown in the default one.
        return $page;
    }

    /**
     * Answers what the comment form sends: a new comment, or a like.
     *
     * The address is public - anyone can fetch a page for a form key and post
     * here - so what it accepts is decided here, not by what the page shows.
     */
    private function answerCommentForm(\SMCstylus\Blog\Model\Post $post): array
    {
        if (!$this->formKeyValidator->validate($this->getRequest())) {
            return $this->refuse(__('Invalid form key. Please refresh the page and try again.'));
        }

        $params = $this->getRequest()->getParams();

        if (isset($params['cmt_text'])) {
            return $this->addComment($post, $params);
        }

        if (isset($params['cmtId'])) {
            return $this->toggleLike((int)$params['cmtId']);
        }

        return [];
    }

    /**
     * Stores a comment, if comments are open here.
     *
     * They were accepted whether or not they were: with comments switched off
     * for the whole blog, or for this one post, a comment posted to the
     * address was still written - and, since approval is off by default,
     * written approved, ready to appear the day comments were turned on.
     */
    private function addComment(\SMCstylus\Blog\Model\Post $post, array $params): array
    {
        if ((int)$this->helperBlog->getCommentConfig('type') !== Type::DEFAULT_COMMENT || !$post->getAllowComment()) {
            return $this->refuse(__('Comments are closed for this post.'));
        }

        $signedIn = $this->session->isLoggedIn();
        $customer = $signedIn ? $this->session->getCustomerData() : null;

        // A guest's name and address are read defensively: a form posted
        // without them raised "Undefined array key" and an error page.
        $name = $customer
            ? trim($customer->getFirstname() . ' ' . $customer->getLastname())
            : trim(strip_tags((string)($params['guestName'] ?? '')));
        $email = $customer ? (string)$customer->getEmail() : trim((string)($params['guestEmail'] ?? ''));
        $text = trim((string)$params['cmt_text']);

        if ($text === '' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->refuse(__('Please give your name, a valid email address and a comment.'));
        }

        $rateLimit = (int)$this->helperBlog->getBlogConfig('comment/rate_limit');

        if ($rateLimit > 0 && $this->postedWithin($rateLimit, $customer ? (int)$customer->getId() : null, $email)) {
            return $this->refuse(__('Please wait %1 seconds before posting another comment.', $rateLimit));
        }

        // Only a comment on this same post can be answered; anything else would
        // be stored under a comment the page never shows.
        $replyId = (int)($params['replyId'] ?? 0);
        if ($replyId && (int)$this->cmtFactory->create()->load($replyId)->getPostId() !== (int)$post->getId()) {
            return $this->refuse(__('The comment you are replying to is not on this post.'));
        }

        $comment = $this->cmtFactory->create()->addData([
            'post_id' => (int)$post->getId(),
            'customer_id' => $customer ? (int)$customer->getId() : 0,
            'parent_id' => $replyId,
            // Stored escaped, as it always was: it is shown as text.
            'content' => htmlentities($text, ENT_COMPAT, 'UTF-8'),
            'user_name' => $customer ? $name : $name . ' (Guest)',
            'user_email' => $email,
            'created_at' => $this->dateTime->date(),
            'status' => $this->helperBlog->getBlogConfig('comment/need_approve') ? Status::PENDING : Status::APPROVED,
            'store_ids' => $this->storeManager->getStore()->getId(),
        ]);

        try {
            $comment->save();

            $this->_eventManager->dispatch('blog_post_comment', ['comment_data' => $comment->getData()]);
        } catch (Exception $e) {
            return $this->refuse($e->getMessage());
        }

        // The id of the comment just saved. It used to be read back as the
        // newest comment in the whole table, which under two posters at once
        // is somebody else's.
        return [
            'cmt_id' => $comment->getId(),
            'cmt_text' => $comment->getContent(),
            // As text: comment.js sets it with .text(), and escaped here it
            // would show its own entities.
            'user_cmt' => (string)$comment->getUserName(),
            'is_reply' => $replyId ? 1 : 0,
            'reply_cmt' => $replyId,
            'created_at' => (string)__('Just now'),
            'status' => $comment->getStatus(),
        ];
    }

    /**
     * Likes a comment, or takes the like back if there already was one.
     *
     * Only someone signed in: a like is held against a customer, and a guest
     * has none. Guests reached here with no customer at all and the request
     * died with "Call to a member function getId() on null".
     */
    private function toggleLike(int $commentId): array
    {
        if (!$this->session->isLoggedIn()) {
            return $this->refuse(__('Please sign in to like a comment.'));
        }

        $customerId = (int)$this->session->getCustomerId();

        // One row looked up directly, rather than every like on the comment
        // loaded and searched in PHP.
        $existing = $this->likeFactory->create()->getCollection()
            ->addFieldToFilter('comment_id', $commentId)
            ->addFieldToFilter('customer_id', $customerId)
            ->getFirstItem();

        try {
            if ($existing->getId()) {
                $existing->delete();
            } else {
                $this->likeFactory->create()->addData(['comment_id' => $commentId, 'customer_id' => $customerId])->save();
            }
        } catch (Exception $e) {
            return $this->refuse($e->getMessage());
        }

        $count = $this->likeFactory->create()->getCollection()->addFieldToFilter('comment_id', $commentId)->getSize();

        // `liked` is "yes" when a like was taken back - what the script reads.
        return [
            'liked' => $existing->getId() ? 'yes' : 'no',
            'comment_id' => $commentId,
            'count_like' => $count ?: '',
            'status' => 'ok',
        ];
    }

    /**
     * Whether this poster - a customer, or a guest by address - has commented
     * within the last `$seconds`.
     */
    private function postedWithin(int $seconds, ?int $customerId, string $email): bool
    {
        $recent = $this->cmtFactory->create()->getCollection()
            ->addFieldToFilter('created_at', ['gteq' => date('Y-m-d H:i:s', time() - $seconds)]);

        $customerId !== null
            ? $recent->addFieldToFilter('customer_id', $customerId)
            : $recent->addFieldToFilter('user_email', $email);

        return $recent->getSize() > 0;
    }

    private function refuse($message): array
    {
        return ['status' => 'error', 'error' => (string)$message];
    }
}
