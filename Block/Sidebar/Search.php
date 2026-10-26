<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Search.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Sidebar;

use Magento\Framework\Exception\NoSuchEntityException;
use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Helper\Data;

/**
 * Class Search
 * @package SMCstylus\Blog\Block\Sidebar
 */
class Search extends Frontend
{
    /**
     * @return string
     * @throws NoSuchEntityException
     */
    public function getSearchBlogData()
    {
        $limit = (int)$this->getSidebarConfig('search/description');
        $entries = [];

        foreach ($this->helperData->getPostList() ?: [] as $post) {
            // Plain text, shortened by characters. It was measured in bytes
            // and cut in characters, so a Romanian summary was shortened well
            // before its limit, and any markup in it went along.
            $summary = '';

            if ($limit > 0) {
                $summary = trim(html_entity_decode(strip_tags((string)$post->getShortDescription()), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if (mb_strlen($summary, 'UTF-8') > $limit) {
                    $summary = rtrim(mb_substr($summary, 0, $limit, 'UTF-8')) . '…';
                }
            }

            $entries[] = [
                'value' => $post->getName(),
                'url' => $post->getUrl(),
                'image' => $this->resizeImage($post->getImage(), '100x'),
                'desc' => $summary,
            ];
        }

        return Data::jsonEncode($entries);
    }

    /**
     * get sidebar config
     *
     * @param $code
     * @param $storeId
     *
     * @return mixed
     */
    public function getSidebarConfig($code, $storeId = null)
    {
        return $this->helperData->getBlogConfig('sidebar/' . $code, $storeId);
    }
}
