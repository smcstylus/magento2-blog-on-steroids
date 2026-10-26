<?php
/**
 * SMCstylus_Blog – the web API for authors.
 *
 * Serves `AuthorRepositoryInterface` by handing each call to `BlogRepository`, which holds
 * the logic for every entity.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use SMCstylus\Blog\Api\AuthorRepositoryInterface;

class AuthorRepository implements AuthorRepositoryInterface
{
    public function __construct(private readonly BlogRepository $blog)
    {
    }

    public function getAll()
    {
        return $this->blog->getAuthorList();
    }

    public function create($author)
    {
        return $this->blog->createAuthor($author);
    }

    public function update($authorId, $author)
    {
        return $this->blog->updateAuthor($authorId, $author);
    }

    public function delete($authorId)
    {
        return $this->blog->deleteAuthor($authorId);
    }
}
