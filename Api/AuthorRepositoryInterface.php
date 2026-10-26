<?php
/**
 * SMCstylus_Blog – the web API for authors.
 *
 * What the web API offers for authors. Each method is one route in
 * `etc/webapi.xml`; the addresses are unchanged from when they all hung off a
 * single 46-method interface, so a caller sees no difference.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api;

interface AuthorRepositoryInterface
{
    /**
     * Every author.
     *
     * @return \SMCstylus\Blog\Api\Data\AuthorInterface[]
     */
    public function getAll();

    /**
     * Creates an author.
     *
     * @param \SMCstylus\Blog\Api\Data\AuthorInterface $author
     * @return \SMCstylus\Blog\Api\Data\AuthorInterface
     * @throws NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function create($author);

    /**
     * Changes an author.
     *
     * @param string $authorId
     * @param \SMCstylus\Blog\Api\Data\AuthorInterface $author
     * @return \SMCstylus\Blog\Api\Data\AuthorInterface
     * @throws InputException
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function update($authorId, $author);

    /**
     * Deletes an author.
     *
     * @param string $authorId
     * @return string
     */
    public function delete($authorId);
}
