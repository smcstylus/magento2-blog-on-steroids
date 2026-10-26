<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for View.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Post;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\Messages;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\Post;

/**
 * Class View
 * @package SMCstylus\Blog\Block\Post
 * @method Post getPost()
 * @method void setPost($post)
 */
class View extends \SMCstylus\Blog\Block\Listpost
{
    /**
     * config logo blog path
     */
    const LOGO = 'smcstylus/blog/logo/';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        parent::_construct();

        $historyId = $this->getRequest()->getParam('historyId');

        if ($historyId) {
            // A revision is previewed as the post it belongs to, with the
            // revision's own values laid over it.
            $revision = $this->helperData->getFactoryByType(Data::TYPE_HISTORY)->create()
                ->load($historyId);

            $post = $this->helperData->getFactoryByType(Data::TYPE_POST)->create()
                ->load($revision->getPostId());
            $post->addData($revision->getData());

            $this->setPost($post);

            return;
        }

        $post = $this->postFactory->create();
        $id = $this->getRequest()->getParam('id');

        if ($id) {
            $post->load($id);
        }

        $this->setPost($post);
    }

    /**
     * @return bool
     */
    public function getRelatedMode()
    {
        return (int)$this->helperData->getPostViewPageConfig('related_mode') === 1;
    }

    /**
     * @return mixed
     */
    protected function getBlogObject()
    {
        return $this->getPost();
    }

    /**
     * check customer is logged in or not
     */
    public function isLoggedIn()
    {
        return $this->helperData->isLogin();
    }

    /**
     * @param $topic
     *
     * @return string
     */
    public function getTopicUrl($topic)
    {
        return $this->helperData->getBlogUrl($topic, Data::TYPE_TOPIC);
    }

    /**
     * @param $tag
     *
     * @return string
     */
    public function getTagUrl($tag)
    {
        return $this->helperData->getBlogUrl($tag, Data::TYPE_TAG);
    }

    /**
     * @param $category
     *
     * @return string
     */
    public function getCategoryUrl($category)
    {
        return $this->helperData->getBlogUrl($category, Data::TYPE_CATEGORY);
    }

    /**
     * @param $code
     *
     * @return mixed
     */
    public function helperComment($code)
    {
        return $this->helperData->getCommentConfig($code);
    }

    /**
     * The Disqus forum to load, or nothing if none is configured.
     *
     * With no forum name the template still wrote the loader, producing a
     * request to `//.disqus.com/embed.js` - a host that does not exist - on
     * every post page. An empty name now means no Disqus at all.
     */
    public function getDisqusShortname(): string
    {
        return trim((string)$this->helperComment('disqus'));
    }

    /**
     * get comments tree html
     *
     * @return mixed
     */
    public function getCommentsHtml()
    {
        return $this->commentTree;
    }

    /**
     * @param $userId
     *
     * @return CustomerInterface
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function getUserComment($userId)
    {
        return $this->customerRepository->getById($userId);
    }

    /**
     * @param $cmtId
     *
     * @return int|string
     */
    public function getCommentLikes($cmtId)
    {
        $likes = (int)$this->likeFactory->create()->getCollection()
            ->addFieldToFilter('comment_id', $cmtId)
            ->getSize();

        // An unliked comment shows nothing rather than a zero.
        return $likes ?: '';
    }

    /**
     * @param $cmtId
     *
     * @return bool
     */
    public function isLiked($cmtId)
    {
        if (!$this->helperData->isLogin()) {
            return false;
        }

        // Asked of the database. This is called once per comment, and used to
        // load every like ever recorded and walk them in PHP each time.
        return (int)$this->likeFactory->create()->getCollection()
            ->addFieldToFilter('customer_id', $this->helperData->getCustomerIdByContext())
            ->addFieldToFilter('comment_id', $cmtId)
            ->getSize() > 0;
    }

    /**
     * @param $postId
     *
     * @return array
     */
    public function getPostComments($postId)
    {
        $comments = $this->cmtFactory->create()->getCollection()
            ->addFieldToFilter('main_table.post_id', $postId);

        $result = [];

        foreach ($comments as $comment) {
            $result[] = $comment->getData();
        }

        return $result;
    }

    /**
     * @param $postId
     * @param $action
     *
     * @return int
     */
    public function getPostLike($postId, $action)
    {
        return (int)$this->postLikeFactory->create()->getCollection()
            ->addFieldToFilter('post_id', $postId)
            ->addFieldToFilter('action', $action)
            ->count();
    }

    /**
     * @param $comment
     *
     * @return string
     */
    public function commentHtml($comment)
    {
        $paragraphs = [];

        foreach (explode("\n", trim($comment)) as $line) {
            $paragraphs[] = '<p>' . $this->escapeHtml($line) . '</p>';
        }

        return implode('', $paragraphs);
    }

    /**
     * @param $comments
     * @param $cmtId
     *
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function getCommentsTree($comments, $cmtId)
    {
        // A comment answers the one its parent_id names; one with answers, shown
        // or still awaiting approval, gets a list for them.
        $answered = [];
        foreach ($comments as $comment) {
            $answered[(int)$comment['parent_id']] = true;
        }

        $this->commentTree .= '<ul class="default-cmt__content__cmt-content row">';
        foreach ($comments as $comment) {
            if ((int)$comment['parent_id'] == $cmtId && $comment['status'] == 1) {
                $isReply = (int)$comment['parent_id'] > 0;
                $replyId = $isReply ? $comment['parent_id'] : '';
                if ($comment['customer_id'] == 0) {
                    $userName = $this->escapeHtml($comment['user_name']);
                } else {
                    $userCmt  = $this->getUserComment($comment['customer_id']);
                    $userName = $this->escapeHtml($userCmt->getFirstName() . ' '
                        . $userCmt->getLastName());
                }
                // Not $id: that is the parent this level lists, and reusing it
                // made every later sibling compare against the comment before it.
                $id                = (int) $comment['comment_id'];
                $countLikes        = $this->getCommentLikes($id);
                $isLiked           = ($this->isLiked($id)) ? "smcstylus_blog-liked" : "smcstylus_blog-like";
                $safeReplyId       = (int) $replyId;
                $this->commentTree .= '<li id="cmt-id-' . $id
                    . '" class="default-cmt__content__cmt-content__cmt-row cmt-row-'
                    . $id . ' cmt-row col-md-12'
                    . ($isReply ? ' reply-row' : '') . '" data-cmt-id="'
                    . $id . '" ' . ($safeReplyId
                        ? 'data-reply-id="' . $safeReplyId . '"' : '') . '>
                                <div class="cmt-row__cmt-username">
                                    <span class="cmt-row__cmt-username username username__'
                    . $id . '">'
                    . $userName . '</span>
                                </div>
                                <div class="cmt-row__cmt-content">
                                   ' . $this->commentHtml($comment['content']) . '
                                </div>
                                <div class="cmt-row__cmt-interactions interactions">
                                    <div class="interactions__btn-actions">
                                        <a class="interactions__btn-actions action btn-like '
                    . $isLiked . '" data-cmt-id="'
                    . $id . '" click="1">
                                        <i class="ri-thumb-up-line" aria-hidden="true"></i>
                                        <span class="count-like__like-text">'
                    . $countLikes . '</span></a>
                                        <a class="interactions__btn-actions action btn-reply" data-cmt-id="'
                    . $id . '">' . __('Reply') . '</a>
                                    </div>
                                    <div class="interactions__cmt-createdat">
                                        <span>' . $this->getDateFormat($comment['created_at']) . '</span>
                                    </div>
                                </div>';
                if (isset($answered[(int)$comment['comment_id']])) {
                    $this->commentTree .= $this->getCommentsTree(
                        $comments,
                        $comment['comment_id']
                    );
                }
                $this->commentTree .= '</li>';
            }
        }
        $this->commentTree .= '</ul>';
    }

    /**
     * get tag list
     *
     * @param Post $post
     *
     * @return string
     */
    public function getTagList($post)
    {
        $tagCollection = $post->getSelectedTagsCollection();
        $result        = '';
        if (!empty($tagCollection)) {
            $listTags = [];
            foreach ($tagCollection as $tag) {
                $listTags[] = '<a class="smcstylus-info" href="' . $this->escapeUrl($this->getTagUrl($tag)) . '">' . $this->escapeHtml($tag->getName()) . '</a>';
            }
            $result = implode(', ', $listTags);
        }

        return $result;
    }

    /**
     * @return string
     */
    public function getLoginUrl()
    {
        return $this->customerUrl->getLoginUrl();
    }

    /**
     * @return string
     */
    public function getRegisterUrl()
    {
        return $this->customerUrl->getRegisterUrl();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        $breadcrumbs = $this->getLayout()->getBlock('breadcrumbs');

        if (!$breadcrumbs) {
            return;
        }

        // Arriving from a category listing keeps that category in the trail.
        $categoryId = $this->getRequest()->getParam('cat');

        if ($categoryId) {
            $category = $this->categoryFactory->create()->load($categoryId);

            if ($category->getId()) {
                $breadcrumbs->addCrumb($category->getUrlKey(), [
                    'label' => $category->getName(),
                    'title' => $category->getName(),
                    'link'  => $this->helperData->getBlogUrl($category, Data::TYPE_CATEGORY)
                ]);
            }
        }

        $post = $this->getPost();

        $breadcrumbs->addCrumb($post->getUrlKey(), [
            'label' => $post->getName(),
            'title' => $post->getName()
        ]);
    }

    /**
     * @param $meta
     *
     * @return array|Phrase|string
     * @throws NoSuchEntityException
     */
    public function getBlogTitle($meta = false)
    {
        $blogTitle = parent::getBlogTitle($meta);
        $post = $this->getBlogObject();

        if (!$post) {
            return $blogTitle;
        }

        if (!$meta) {
            return ucfirst($post->getName());
        }

        $metaTitle = $this->helperData->getMetaTitleByStoreId($post->getMetaTitle());
        $blogTitle[] = $metaTitle ?: ucfirst($post->getName());

        return $blogTitle;
    }

    /**
     * One message, marked up like the page's own, for the comment script to
     * show. It may carry links.
     *
     * @param string $priority 'error' or 'success'; the Messages block's own
     *                         adder names, 'adderror' and 'addsuccess', too
     * @param \Magento\Framework\Phrase|string $message translated already, or
     *                         a source string to translate
     *
     * @return string
     */
    public function getMessagesHtml($priority, $message)
    {
        $text = $message instanceof \Magento\Framework\Phrase ? $message : __($message);

        /** @var Messages $messages */
        $messages = $this->_layout->createBlock(Messages::class);
        if (in_array(strtolower((string)$priority), ['success', 'addsuccess'], true)) {
            $messages->addSuccess((string)$text);
        } else {
            $messages->addError((string)$text);
        }

        return $messages->toHtml();
    }

    /**
     * @return string
     */
    public function getDisplayOrder()
    {
        return $this->helperData->getPostViewPageConfig('display_order');
    }

    /**
     * @return PostCollection
     */
    public function getRecentPosts()
    {
        return $this->helperData->getRecentPosts(
            (int)($this->helperData->getBlogConfig('post_view_content/recent_posts/recent_post') ?: 5)
        );
    }

    /**
     * @return PostCollection
     */
    public function getPopularPosts()
    {
        return $this->helperData->getPopularPosts(
            (int)($this->helperData->getBlogConfig('post_view_content/recent_posts/popular_post') ?: 5)
        );
    }

    /**
     * @return string
     */
    public function getCustomCss()
    {
        return $this->helperData->getCustomCss();
    }

    /**
     * @return string
     */
    public function getCustomJs()
    {
        return $this->helperData->getCustomJs();
    }
}
