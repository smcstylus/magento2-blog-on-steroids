<?php
/**
 * SMCstylus_Blog – a comment, as the web API reads it.
 *
 * The API only ever returns comments; nothing creates one through it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api\Data;

interface CommentInterface
{
    /**
     * The comment id.
     *
     * @return int|null
     */
    public function getId();

    /**
     * @param int|null $id
     * @return $this
     */
    public function setId($id);

    /**
     * The post it was left on.
     *
     * @return int|null
     */
    public function getPostId();

    /**
     * @param int|null $postId
     * @return $this
     */
    public function setPostId($postId);

    /**
     * What was written, stored escaped.
     *
     * @return string|null
     */
    public function getContent();

    /**
     * @param string|null $content
     * @return $this
     */
    public function setContent($content);

    /**
     * The name it was left under.
     *
     * @return string|null
     */
    public function getUserName();

    /**
     * @param string|null $userName
     * @return $this
     */
    public function setUserName($userName);

    /**
     * The address it was left with.
     *
     * @return string|null
     */
    public function getUserEmail();

    /**
     * @param string|null $userEmail
     * @return $this
     */
    public function setUserEmail($userEmail);

    /**
     * Approved, pending or spam.
     *
     * @return int|null
     */
    public function getStatus();

    /**
     * @param int|null $status
     * @return $this
     */
    public function setStatus($status);

    /**
     * The store view it was left on.
     *
     * @return string|null
     */
    public function getStoreIds();

    /**
     * @param string|null $storeIds
     * @return $this
     */
    public function setStoreIds($storeIds);

    /**
     * Where it was imported from, if anywhere.
     *
     * @return string|null
     */
    public function getImportSource();

    /**
     * When it was left.
     *
     * @return string|null
     */
    public function getCreatedAt();

    /**
     * @param string|null $createdAt
     * @return $this
     */
    public function setCreatedAt($createdAt);
}
