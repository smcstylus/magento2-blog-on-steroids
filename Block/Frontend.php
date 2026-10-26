<?php
/**
 * SMCstylus_Blog – Frontend Block.
 *
 * Main frontend block providing blog functionality:
 *  • Post listings, single post view
 *  • Category, tag, topic navigation
 *  • Author management and comments
 *  • Sidebar widgets (search, most viewed)
 *
 *  • Read-only data access
 *  • Uses ACL-protected admin configurations
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block;

use Exception;
use Magento\Cms\Model\Template\FilterProvider;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Url;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\Category as CategoryOptions;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\Tag as TagOptions;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\Topic as TopicOptions;
use SMCstylus\Blog\Block\Frontend\DataProvider\CategoryProvider;
use SMCstylus\Blog\Block\Frontend\DataProvider\CommentProvider;
use SMCstylus\Blog\Block\Frontend\DataProvider\ImageProvider;
use SMCstylus\Blog\Block\Frontend\DataProvider\PostInfoProvider;
use SMCstylus\Blog\Helper\Data as HelperData;
use SMCstylus\Blog\Helper\Image;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Model\CommentFactory;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;
use SMCstylus\Blog\Model\LikeFactory;
use SMCstylus\Blog\Model\Post;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\PostLikeFactory;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\MainCore\Logger\ModuleLoggerTrait;

/**
 * Class Frontend
 * @package SMCstylus\Blog\Block
 */
class Frontend extends Template implements IdentityInterface
{
    use ModuleLoggerTrait;
    /**
     * @var FilterProvider
     */
    public $filterProvider;

    /**
     * @var HelperData
     */
    public $helperData;

    /**
     * @var StoreManagerInterface
     */
    public $store;

    /**
     * @var CommentFactory
     */
    public $cmtFactory;

    /**
     * @var LikeFactory
     */
    public $likeFactory;

    /**
     * @var CustomerRepositoryInterface
     */
    public $customerRepository;

    /**
     * @var
     */
    public $commentTree;

    /**
     * @var Registry
     */
    protected $coreRegistry;

    /**
     * @var DateTime
     */
    public $dateTime;

    /**
     * @var PostFactory
     */
    protected $postFactory;

    /**
     * @var CategoryFactory
     */
    protected $categoryFactory;

    /**
     * @var Url
     */
    protected $customerUrl;

    /**
     * @var CategoryOptions
     */
    protected $categoryOptions;

    /**
     * @var TopicOptions
     */
    protected $topicOptions;

    /**
     * @var TagOptions
     */
    protected $tagOptions;

    /**
     * @var PostLikeFactory
     */
    protected $postLikeFactory;

    /**
     * @var AuthorStatus
     */
    protected $authorStatusType;

    /**
     * @var ThemeProviderInterface
     */
    protected $themeProvider;

    /**
     * @var EncryptorInterface
     */
    public $enc;

    /**
     * @var LoggerManager
     */
    private LoggerManager $loggerManager;

    /**
     * @var PostInfoProvider
     */
    protected $postInfoProvider;

    /**
     * @var ImageProvider
     */
    protected $imageProvider;

    /**
     * Frontend constructor.
     *
     * @param Context $context
     * @param FilterProvider $filterProvider
     * @param CommentFactory $commentFactory
     * @param LikeFactory $likeFactory
     * @param CustomerRepositoryInterface $customerRepository
     * @param Registry $coreRegistry
     * @param HelperData $helperData
     * @param Url $customerUrl
     * @param CategoryFactory $categoryFactory
     * @param PostFactory $postFactory
     * @param DateTime $dateTime
     * @param PostLikeFactory $postLikeFactory
     * @param CategoryOptions $category
     * @param TopicOptions $topic
     * @param TagOptions $tag
     * @param ThemeProviderInterface $themeProvider
     * @param EncryptorInterface $enc
     * @param AuthorStatus $authorStatus
     * @param LoggerManager $loggerManager
     * @param PostInfoProvider $postInfoProvider
     * @param ImageProvider $imageProvider
     * @param array $data
     */
    public function __construct(
        Context $context,
        FilterProvider $filterProvider,
        CommentFactory $commentFactory,
        LikeFactory $likeFactory,
        CustomerRepositoryInterface $customerRepository,
        Registry $coreRegistry,
        HelperData $helperData,
        Url $customerUrl,
        CategoryFactory $categoryFactory,
        PostFactory $postFactory,
        DateTime $dateTime,
        PostLikeFactory $postLikeFactory,
        CategoryOptions $category,
        TopicOptions $topic,
        TagOptions $tag,
        ThemeProviderInterface $themeProvider,
        EncryptorInterface $enc,
        AuthorStatus $authorStatus,
        LoggerManager $loggerManager,
        PostInfoProvider $postInfoProvider,
        ImageProvider $imageProvider,
        array $data = []
    ) {
        $this->filterProvider     = $filterProvider;
        $this->cmtFactory         = $commentFactory;
        $this->likeFactory        = $likeFactory;
        $this->customerRepository = $customerRepository;
        $this->helperData         = $helperData;
        $this->coreRegistry       = $coreRegistry;
        $this->dateTime           = $dateTime;
        $this->categoryFactory    = $categoryFactory;
        $this->postFactory        = $postFactory;
        $this->customerUrl        = $customerUrl;
        $this->postLikeFactory    = $postLikeFactory;
        $this->categoryOptions    = $category;
        $this->topicOptions       = $topic;
        $this->tagOptions         = $tag;
        $this->authorStatusType   = $authorStatus;
        $this->themeProvider      = $themeProvider;
        $this->store              = $context->getStoreManager();
        $this->enc                = $enc;
        $this->loggerManager      = $loggerManager;
        $this->postInfoProvider   = $postInfoProvider;
        $this->imageProvider      = $imageProvider;

        parent::__construct($context, $data);
    }

    /**
     * @return HelperData
     */
    public function getBlogHelper()
    {
        return $this->helperData;
    }

    /**
     * Mark cacheable Blog pages and widgets for post-change invalidation.
     */
    public function getIdentities(): array
    {
        return [Post::CACHE_TAG];
    }

    /**
     * Whether a sidebar taxonomy should be contained in a scrollable card.
     */
    public function usesSidebarScrollableCard(string $section): bool
    {
        return (bool)$this->helperData->getBlogConfig('sidebar/' . $section . '/scrollable_card');
    }

    /**
     * Visible sidebar rows are bounded even when a value was imported directly.
     */
    public function getSidebarScrollableCardRows(string $section): int
    {
        $rows = (int)$this->helperData->getBlogConfig('sidebar/' . $section . '/visible_rows');

        return max(5, min(50, $rows ?: 12));
    }

    /**
     * @return bool
     */
    public function isBlogEnabled()
    {
        return $this->helperData->isEnabled();
    }

    /**
     * @param string $content
     *
     * @return string
     */
    public function getPageFilter($content)
    {
        try {
            return $this->replaceMissingContentImages(
                $this->filterProvider->getPageFilter()->filter((string) $content)
            );
        } catch (Exception $e) {
            return '';
        }
    }

    /**
     * Replace an unavailable local content image without changing its HTML dimensions.
     *
     * @param string $content
     * @return string
     */
    private function replaceMissingContentImages(string $content): string
    {
        return (string)preg_replace_callback(
            '#(<img\b[^>]*\bsrc=(["\']))([^"\']*)(\2)([^>]*>)#i',
            function (array $matches): string {
                $path = (string)parse_url(html_entity_decode($matches[3]), PHP_URL_PATH);
                $prefix = '/media/';
                $offset = strpos($path, $prefix);

                if ($offset === false) {
                    return $matches[0];
                }

                $relativePath = ltrim(substr($path, $offset + strlen($prefix)), '/');
                $mediaFile = BP . '/pub/media/' . $relativePath;

                if ($relativePath === '' || str_contains($relativePath, '..') || is_file($mediaFile)) {
                    return $matches[0];
                }

                return $matches[1]
                    . $this->getViewFileUrl('SMCstylus_Blog::media/images/smcstylus-blog-on-steroids-no-image.svg')
                    . $matches[4]
                    . $matches[5];
            },
            $content
        );
    }

    /**
     * @param string $image
     * @param string $type
     *
     * @return string
     * @throws NoSuchEntityException
     */
    public function getImageUrl($image, $type = Image::TEMPLATE_MEDIA_TYPE_POST)
    {
        $this->imageProvider->setDefaultImageUrl(
            $type === Image::TEMPLATE_MEDIA_TYPE_AUTH ? $this->getDefaultAuthorImage() : $this->getDefaultImageUrl()
        );
        return $this->imageProvider->getImageUrl($image, $type);
    }

    /**
     * @param string|Object $urlKey
     * @param null $type
     *
     * @return string
     */
    public function getRssUrl($urlKey, $type = null)
    {
        if (is_object($urlKey)) {
            $urlKey = $urlKey->getUrlKey();
        }

        $urlKey = ($type ? $type . '/' : '') . $urlKey;
        $url    = $this->helperData->getUrl($this->helperData->getRoute() . '/' . $urlKey);

        return rtrim($url, '/') . '.xml';
    }

    /**
     * @param Post $post
     *
     * @return Phrase|string
     */
    public function getPostInfo($post)
    {
        return $this->postInfoProvider->getPostInfo($post);
    }


    /**
     * Get list category html of post
     *
     * @param Post $post
     *
     * @return string|null
     */
    public function getPostCategoryHtml($post)
    {
        $categoryHtml = [];

        try {
            if (!$post->getCategoryIds()) {
                return null;
            }

            $categories = $this->helperData->getCategoryCollection($post->getCategoryIds());
            foreach ($categories as $_cat) {
                $categoryHtml[] = '<a class="smcstylus-info" href="'
                    . $this->helperData->getBlogUrl(
                        $_cat,
                        HelperData::TYPE_CATEGORY
                    )
                    . '">' . $this->escapeHtml($_cat->getName()) . '</a>';
            }
        } catch (Exception $e) {
            return null;
        }

        return implode(', ', $categoryHtml);
    }

    /**
     * @param string $date
     * @param bool $monthly
     *
     * @return false|string|null
     */
    public function getDateFormat($date, $monthly = false)
    {
        try {
            $date = $this->helperData->getDateFormat($date, $monthly);
        } catch (Exception $e) {
            $date = null;
        }

        return $date;
    }

    /**
     * @param string $image
     * @param null $size
     * @param string $type
     *
     * @return string
     * @throws NoSuchEntityException
     */
    public function resizeImage($image, $size = null, $type = Image::TEMPLATE_MEDIA_TYPE_POST)
    {
        $this->imageProvider->setDefaultImageUrl($this->getDefaultImageUrl());
        return $this->imageProvider->resizeImage($image, $size, $type);
    }

    /**
     * get default image url
     */
    public function getDefaultImageUrl()
    {
        return $this->getViewFileUrl('SMCstylus_Blog::media/images/smcstylus-blog-on-steroids-no-image.svg');
    }

    /**
     * @return string
     */
    public function getDefaultAuthorImage()
    {
        return $this->getViewFileUrl('SMCstylus_Blog::media/images/user-line.svg');
    }

    /**
     * Whether the store's theme is the one named - or one built on it, as a
     * child theme is - by the start of its code, `Smartwave/porto` say.
     */
    protected function themeDescendsFrom(string $codePrefix): bool
    {
        $theme = $this->themeProvider->getThemeById($this->helperData->getCurrentThemeId());

        for (; $theme && $theme->getId(); $theme = $theme->getParentTheme()) {
            if (str_starts_with((string)$theme->getCode(), $codePrefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The post a sidebar's "only for the current post" filter narrows to: the
     * one the page shows, on a post page or its preview, and none elsewhere.
     * The router sets `id` on category, tag, topic and author pages too, so
     * reading it anywhere made those sidebars list the terms of whichever
     * post shared that number, or nothing.
     */
    protected function getCurrentPostIdForSidebar(): int
    {
        $action = $this->getRequest()->getFullActionName();

        return in_array($action, ['smcstylus_blog_post_view', 'smcstylus_blog_post_preview'], true)
            ? (int)$this->getRequest()->getParam('id')
            : 0;
    }
}
