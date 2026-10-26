<?php
/**
 * SMCstylus_Blog – CategoryProvider Data Provider.
 *
 * Handles category retrieval and HTML rendering for posts
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Frontend\DataProvider;

use Exception;
use SMCstylus\Blog\Helper\Data as HelperData;
use SMCstylus\Blog\Model\Post;

/**
 * Provides category-related data and HTML rendering
 */
class CategoryProvider
{
    /**
     * @var HelperData
     */
    private HelperData $helperData;

    public function __construct(HelperData $helperData)
    {
        $this->helperData = $helperData;
    }

    /**
     * Get list of categories as HTML links for a post
     *
     * @param Post $post
     * @return string|null HTML with category links, or null if none
     */
    public function getPostCategoryHtml(Post $post): ?string
    {
        $categoryHtml = [];

        try {
            if (!$post->getCategoryIds()) {
                return null;
            }

            $categories = $this->helperData->getCategoryCollection($post->getCategoryIds());

            foreach ($categories as $_cat) {
                $categoryHtml[] = '<a class="smcstylus-info" href="'
                    . $this->helperData->getBlogUrl($_cat, HelperData::TYPE_CATEGORY)
                    . '">' . htmlspecialchars($_cat->getName(), ENT_QUOTES, 'UTF-8') . '</a>';
            }
        } catch (Exception $e) {
            return null;
        }

        return !empty($categoryHtml) ? implode(', ', $categoryHtml) : null;
    }
}
