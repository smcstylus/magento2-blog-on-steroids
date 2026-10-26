<?php
/**
 * SMCstylus_Blog – PostInfoProvider Data Provider.
 *
 * Extracts post metadata rendering logic from Frontend block:
 *  • Likes count
 *  • Date formatting
 *  • Category links
 *  • Author information
 *  • Comment count
 *  • View traffic
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Frontend\DataProvider;

use Exception;
use Magento\Framework\Phrase;
use SMCstylus\Blog\Model\Post;
use SMCstylus\Blog\Model\PostLikeFactory;
use SMCstylus\Blog\Helper\Data as HelperData;

/**
 * Provides formatted post info (date, author, comments, likes, traffic)
 */
class PostInfoProvider
{
    /**
     * @var PostLikeFactory
     */
    private PostLikeFactory $postLikeFactory;

    /**
     * @var HelperData
     */
    private HelperData $helperData;

    /**
     * @var CommentProvider
     */
    private CommentProvider $commentProvider;

    /**
     * @var CategoryProvider
     */
    private CategoryProvider $categoryProvider;

    public function __construct(
        PostLikeFactory $postLikeFactory,
        HelperData $helperData,
        CommentProvider $commentProvider,
        CategoryProvider $categoryProvider
    ) {
        $this->postLikeFactory = $postLikeFactory;
        $this->helperData = $helperData;
        $this->commentProvider = $commentProvider;
        $this->categoryProvider = $categoryProvider;
    }

    /**
     * Get formatted post information (metadata with HTML)
     *
     * @param Post $post
     * @return Phrase|string HTML-formatted post info
     */
    public function getPostInfo(Post $post)
    {
        try {
            $html = $this->formatDate($post);

            if ($categoryHtml = $this->categoryProvider->getPostCategoryHtml($post)) {
                $postedInText = $this->helperData->getBlogConfig('list_post_content/list_post/posted_in_text') ?: __('Posted in');
                $html .= '| ' . $postedInText . ' ' . $categoryHtml;
            }

            $html = $this->appendAuthorInfo($post, $html);
            $html = $this->appendCommentCount($post, $html);
            $html = $this->appendViewTraffic($post, $html);
            $html = $this->appendLikesCount($post, $html);

            return $html;
        } catch (Exception $e) {
            return '';
        }
    }

    /**
     * Format publish date with icon
     */
    private function formatDate(Post $post): string
    {
        return (string)__( '<i class="ri-calendar-line" aria-hidden="true"></i> %1',
            $this->helperData->getDateFormat($post->getPublishDate())
        );
    }

    /**
     * Append author information if available
     */
    private function appendAuthorInfo(Post $post, string $html): string
    {
        $author = $this->helperData->getAuthorByPost($post);
        if ($author && $author->getName() && $this->helperData->showAuthorInfo()) {
            // Note: escapeHtml should be called by the block template, not here
            $authorLink = '<a class="smcstylus-info" href="' . $author->getUrl() . '">'
                . htmlspecialchars($author->getName(), ENT_QUOTES, 'UTF-8') . '</a>';
            $html .= __('| <i class="ri-user-line" aria-hidden="true"></i> %1', $authorLink);
        }

        return $html;
    }

    /**
     * Append comment count if any
     */
    private function appendCommentCount(Post $post, string $html): string
    {
        // The blog's own comments only; it counted them whatever the comment
        // type, "Disable Completely" included.
        if ((int)$this->helperData->getCommentConfig('type') !== \SMCstylus\Blog\Model\Config\Source\Comments\Type::DEFAULT_COMMENT) {
            return $html;
        }

        $commentCount = $this->commentProvider->getCommentCount($post);
        if ($commentCount > 0) {
            $html .= __('| <i class="ri-chat-3-line" aria-hidden="true"></i> %1', $commentCount);
        }

        return $html;
    }

    /**
     * Append view traffic if available
     */
    private function appendViewTraffic(Post $post, string $html): string
    {
        if ($post->getViewTraffic()) {
            $html .= __('| <i class="ri-eye-line" aria-hidden="true"></i> %1', $post->getViewTraffic());
        }

        return $html;
    }

    /**
     * Append likes count if any
     */
    private function appendLikesCount(Post $post, string $html): string
    {
        $likeCollection = $this->postLikeFactory->create()->getCollection();
        $likeCount = $likeCollection->addFieldToFilter('post_id', $post->getId())
            ->addFieldToFilter('action', '1')->count();

        if ($likeCount > 0) {
            $html .= __('| <i class="ri-thumb-up-line" aria-hidden="true"></i> %1', $likeCount);
        }

        return $html;
    }
}
