<?php
/**
 * SMCstylus_Blog – Block: an author's own posts, on their account page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Post;

use Exception;
use Magento\Framework\UrlInterface;
use Magento\Theme\Block\Html\Pager;
use SMCstylus\Blog\Block\Concern\ConfiguresStorefrontEditor;
use SMCstylus\Blog\Block\Listpost;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;

/**
 * The page `post/history` renders for an author: their posts, each with its
 * review status, and what the add/edit popup needs to fill itself.
 */
class AuthorPost extends Listpost
{
    use ConfiguresStorefrontEditor;

    /**
     * Encoding for anything written into a <script>: a post's content is the
     * author's own HTML, and a `</script>` in it must not end the script.
     */
    private const SCRIPT_JSON = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    public function getPostCollection()
    {
        try {
            $posts = $this->helperData->getFactoryByType()->create()->getCollection();
            $this->helperData->addStoreFilter($posts, $this->store->getStore()->getId());
            $posts->addFieldToFilter('author_id', $this->getAuthor()->getId());

            if ($posts->getSize()) {
                $limits = explode(',', (string)$this->helperData->getDisplayConfig('pagination'));
                $pager = $this->getLayout()->createBlock(Pager::class, 'smcstylus_blog.post.pager');
                $pager->setAvailableLimit(array_combine($limits, $limits))->setCollection($posts);
                $this->setChild('pager', $pager);
            }
        } catch (Exception $e) {
            $posts = null;
        }

        return $posts;
    }

    /**
     * A post's review status as a badge; anything unknown reads as pending.
     */
    public function getStatusHtmlById($statusId)
    {
        $labels = $this->authorStatusType->toArray();
        $statusId = isset($labels[$statusId]) ? (string)$statusId : AuthorStatus::PENDING;
        $class = [AuthorStatus::APPROVED => 'approved', AuthorStatus::DISAPPROVED => 'disapproved'][$statusId] ?? 'pending';

        return sprintf(
            '<div class="smcstylus-post-status smcstylus-post-%s">%s</div>',
            $class,
            $this->escapeHtml(__($labels[$statusId]->getText()))
        );
    }

    /**
     * The settings `js/managePost` starts with. They were written into the
     * template one by one, the post data through escapeHtml(): its quotes
     * became `&quot;`, which a script does not decode, so the configuration
     * stopped being JSON the moment an author had a post.
     */
    public function getManageScriptConfig($postCollection): string
    {
        return (string)json_encode(['*' => ['SMCstylus_Blog/js/managePost' => [
            'deleteUrl' => $this->getUrl('smcstylus_blog/post/deletepost'),
            'basePubUrl' => $this->getBaseMediaUrl(),
            'postDatas' => (object)$this->postData($postCollection),
            'editorVersion' => (string)$this->getVersion(),
            'magentoVersion' => (string)$this->getMagentoVersion(),
        ]]], self::SCRIPT_JSON);
    }

    private function postData($postCollection): array
    {
        $data = [];

        if (!$postCollection) {
            return $data;
        }

        try {
            foreach ($postCollection->getItems() as $post) {
                // Asked for so the relations land in the data below.
                $post->getCategoryIds();
                $post->getTopicIds();
                $post->getTagIds();

                if ($post->getPostContent()) {
                    $post->setData('post_content', $this->getPageFilter($post->getPostContent()));
                }

                $post = $this->helperData->formatPublishDate($post);
                $data[$post->getId()] = $post->getData();
            }
        } catch (Exception $e) {
            return [];
        }

        return $data;
    }

    public function getAuthorName()
    {
        return $this->getAuthor()->getName();
    }

    public function getAuthorStatus()
    {
        return (string)$this->getAuthor()->getStatus() === AuthorStatus::APPROVED;
    }

    public function getAuthor()
    {
        return $this->coreRegistry->registry('smcstylus_author');
    }

    public function getBlogTitle($meta = false)
    {
        $name = $this->getAuthor()->getName();

        return $meta ? [$name] : $name;
    }

    public function getBaseMediaUrl()
    {
        return $this->_storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA);
    }
}
