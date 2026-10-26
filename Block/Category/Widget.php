<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Widget.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Category;

use Exception;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Phrase;
use SMCstylus\Blog\Block\Adminhtml\Category\Tree;
use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Helper\Data;
use Throwable;

/**
 * Class Widget
 * @package SMCstylus\Blog\Block\Category
 */
class Widget extends Frontend
{
    /** @var array<int, int> */
    private array $postCounts = [];

    /**
     * @return mixed|null
     */
    public function getTree()
    {
        try {
            // Built through the object manager on purpose: this is an adminhtml
            // block, and letting the layout create it would run its
            // _prepareLayout(), which builds admin buttons and asks for an admin
            // URL. Injecting the factory instead would mean mirroring the
            // twenty-one constructor arguments of Frontend.
            // ponytail: service locator, inject the factory if Frontend's
            // constructor is ever reworked.
            $tree = ObjectManager::getInstance()->create(Tree::class);

            return $tree->getTree(null, $this->store->getStore()->getId());
        } catch (Throwable $e) {
            // Catching Throwable, not Exception: a TypeError in the tree used to
            // take the whole page down instead of leaving the widget empty.
            return null;
        }
    }

    /**
     * @param array $tree
     *
     * @return Phrase|string
     */
    public function getCategoryTreeHtml($tree)
    {
        if (!$tree) {
            return __('No Categories.');
        }

        $html = '';
        foreach ($tree as $value) {
            if (!$value) {
                continue;
            }
            if ($value['enabled']) {
                $level = count(explode('/', ($value['path'])));
                $childrenHtml = isset($value['children']) && $level < 4
                    ? $this->getCategoryTreeHtml($value['children'])
                    : '';
                $categoryId = (int)($value['id'] ?? $value['category_id'] ?? 0);
                $postCount = $this->getCategoryPostCount($categoryId);

                if ($postCount === 0) {
                    $html .= $childrenHtml;
                    continue;
                }

                $hasChild = $childrenHtml !== '';
                $name = (string)($value['sortName'] ?? strip_tags($value['text'] ?? ''));
                $html .= '<ul class="block-content menu-categories category-level'
                    . $level . '" style="margin-bottom:0px;margin-top:8px;">';
                $html .= '<li class="category-item">';
                $html .= $hasChild ? '<i class="ri-add-box-line smcstylus-blog-expand-tree-' . $level . '"></i>' : '';
                $html .= '<a class="list-categories" href="' . $this->getCategoryUrl($value['url']) . '">';
                $html .= '<i class="ri-folder-open-line">&nbsp;&nbsp;</i>';
                $html .= $this->escapeHtml(ucfirst($name)) . ' (' . $postCount . ')</a>';
                $html .= $childrenHtml;
                $html .= '</li>';
                $html .= '</ul>';
            }
        }

        return $html;
    }

    /**
     * @param iterable $categories
     * @return array<int, int>
     */
    public function getCategoryPostCounts(iterable $categories): array
    {
        $counts = [];
        foreach ($categories as $category) {
            $categoryId = (int)$category->getId();
            $counts[$categoryId] = $this->getCategoryPostCount($categoryId);
        }

        return $counts;
    }

    private function getCategoryPostCount(int $categoryId): int
    {
        if (!array_key_exists($categoryId, $this->postCounts)) {
            try {
                $posts = $this->helperData->getPostCollection(Data::TYPE_CATEGORY, $categoryId);
                $this->postCounts[$categoryId] = $posts ? (int)$posts->getSize() : 0;
            } catch (Exception $e) {
                $this->postCounts[$categoryId] = 0;
            }
        }

        return $this->postCounts[$categoryId];
    }

    /**
     * @param string $category
     * @return string
     */
    public function getCategoryUrl($category)
    {
        return $this->helperData->getBlogUrl($category, Data::TYPE_CATEGORY);
    }

    /**
     * Returns sorted & filtered category collection based on config.
     * Used when post_view_filter = post_related or when a non-default sort is set.
     * Falls back to getTree() display in template.
     */
    public function getSortedFilteredCategoryList()
    {
        try {
            $collection = $this->helperData->getObjectList(Data::TYPE_CATEGORY);

            // Post view filter
            $filterMode = (string)$this->helperData->getBlogConfig('sidebar/category_sidebar/post_view_filter');
            if ($filterMode === 'post_related') {
                $postId = $this->getCurrentPostIdForSidebar();
                if ($postId) {
                    $collection->getSelect()
                        ->join(
                            ['pc' => $collection->getResource()->getTable('smcstylus_blog_post_category')],
                            'main_table.category_id = pc.category_id AND pc.post_id = ' . $postId,
                            []
                        );
                }
            }

            // Sort
            $sort = (string)$this->helperData->getBlogConfig('sidebar/category_sidebar/sort_order') ?: 'name_asc';
            switch ($sort) {
                case 'name_desc':
                    $collection->setOrder('name', 'DESC');
                    break;
                case 'date_asc':
                    $collection->setOrder('created_at', 'ASC');
                    break;
                case 'date_desc':
                    $collection->setOrder('created_at', 'DESC');
                    break;
                case 'posts_asc':
                case 'posts_desc':
                    $dir = $sort === 'posts_asc' ? 'ASC' : 'DESC';
                    $table = $collection->getResource()->getTable('smcstylus_blog_post_category');
                    // Published posts only, the ones the counts beside each name show; this
                    // counted disabled and unpublished posts too.
                    $publishedPosts = $collection->getResource()->getTable('smcstylus_blog_post');
                    $collection->getSelect()->joinLeft(
                        ['pc_sub' => new \Zend_Db_Expr(
                            "(SELECT l.category_id, COUNT(*) AS post_count FROM {$table} l"
                            . " JOIN {$publishedPosts} p ON p.post_id = l.post_id AND p.enabled = 1 AND p.publish_date <= NOW()"
                            . " GROUP BY l.category_id)"
                        )],
                        'main_table.category_id = pc_sub.category_id',
                        ['post_count' => 'COALESCE(pc_sub.post_count, 0)']
                    )->order("post_count {$dir}");
                    break;
                default:
                    $collection->setOrder('name', 'ASC');
            }

            return $collection;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Whether to use flat sorted list instead of tree (when filter or non-default sort is active).
     */
    public function useFlatList(): bool
    {
        $filterMode = (string)$this->helperData->getBlogConfig('sidebar/category_sidebar/post_view_filter');
        $sort       = (string)$this->helperData->getBlogConfig('sidebar/category_sidebar/sort_order') ?: 'name_asc';
        $postId     = $this->getCurrentPostIdForSidebar();

        // Use flat list if: post_related filter (and we're on a post page), or non-alphabetical sort
        if ($filterMode === 'post_related' && $postId) {
            return true;
        }
        if (in_array($sort, ['name_desc', 'date_asc', 'date_desc', 'posts_asc', 'posts_desc'])) {
            return true;
        }
        return false;
    }
}
