<?php
/**
 * SMCstylus_Blog – the web API for tags.
 *
 * Serves `TagRepositoryInterface` by handing each call to `BlogRepository`, which holds
 * the logic for every entity.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use SMCstylus\Blog\Api\TagRepositoryInterface;

class TagRepository implements TagRepositoryInterface
{
    public function __construct(private readonly BlogRepository $blog)
    {
    }

    public function getAll()
    {
        return $this->blog->getAllTag();
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        return $this->blog->getTagList($searchCriteria);
    }

    public function get($tagId)
    {
        return $this->blog->getTagView($tagId);
    }

    public function create($tag)
    {
        return $this->blog->createTag($tag);
    }

    public function update($tagId, $tag)
    {
        return $this->blog->updateTag($tagId, $tag);
    }

    public function delete($tagId)
    {
        return $this->blog->deleteTag($tagId);
    }
}
