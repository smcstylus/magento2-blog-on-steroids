<?php
/**
 * SMCstylus_Blog – the web API for categories.
 *
 * Serves `CategoryRepositoryInterface` by handing each call to `BlogRepository`, which holds
 * the logic for every entity.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use SMCstylus\Blog\Api\CategoryRepositoryInterface;

class CategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(private readonly BlogRepository $blog)
    {
    }

    public function getAll()
    {
        return $this->blog->getAllCategory();
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        return $this->blog->getCategoryList($searchCriteria);
    }

    public function get($categoryId)
    {
        return $this->blog->getCategoryView($categoryId);
    }

    public function getByPostId($postId)
    {
        return $this->blog->getCategoriesByPostId($postId);
    }

    public function create($category)
    {
        return $this->blog->createCategory($category);
    }

    public function update($categoryId, $category)
    {
        return $this->blog->updateCategory($categoryId, $category);
    }

    public function delete($categoryId)
    {
        return $this->blog->deleteCategory($categoryId);
    }
}
