<?php
/**
 * SMCstylus_Blog – an author, as the web API reads and writes it.
 *
 * An author is either an administrator writing in the admin or a customer who
 * signed up on the storefront; `customer_id` is set for the second.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api\Data;

interface AuthorInterface
{
    /**
     * The author id.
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
     * The display name.
     *
     * @return string|null
     */
    public function getName();

    /**
     * @param string|null $name
     * @return $this
     */
    public function setName($name);

    /**
     * The url key of their page.
     *
     * @return string|null
     */
    public function getUrlKey();

    /**
     * @param string|null $urlKey
     * @return $this
     */
    public function setUrlKey($urlKey);

    /**
     * A short biography, as html.
     *
     * @return string|null
     */
    public function getShortDescription();

    /**
     * @param string|null $shortDescription
     * @return $this
     */
    public function setShortDescription($shortDescription);

    /**
     * Their picture, relative to the media folder.
     *
     * @return string|null
     */
    public function getImage();

    /**
     * @param string|null $image
     * @return $this
     */
    public function setImage($image);

    /**
     * The customer behind a storefront author.
     *
     * @return int|null
     */
    public function getCustomerId();

    /**
     * @param int|null $customerId
     * @return $this
     */
    public function setCustomerId($customerId);

    /**
     * Whether they write from the admin or the storefront.
     *
     * @return int|null
     */
    public function getType();

    /**
     * @param int|null $type
     * @return $this
     */
    public function setType($type);

    /**
     * Whether a storefront author is approved.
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
     * Their Facebook address.
     *
     * @return string|null
     */
    public function getFacebookLink();

    /**
     * @param string|null $facebookLink
     * @return $this
     */
    public function setFacebookLink($facebookLink);

    /**
     * Their X / Twitter address.
     *
     * @return string|null
     */
    public function getTwitterLink();

    /**
     * @param string|null $twitterLink
     * @return $this
     */
    public function setTwitterLink($twitterLink);

    /**
     * When the author was created.
     *
     * @return string|null
     */
    public function getCreatedAt();

    /**
     * @param string|null $createdAt
     * @return $this
     */
    public function setCreatedAt($createdAt);

    /**
     * When the author was last changed.
     *
     * @return string|null
     */
    public function getUpdatedAt();

    /**
     * @param string|null $updatedAt
     * @return $this
     */
    public function setUpdatedAt($updatedAt);
}
