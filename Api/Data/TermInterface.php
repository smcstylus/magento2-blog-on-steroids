<?php
/**
 * SMCstylus_Blog – what a category, a tag and a topic have in common.
 *
 * A category, a tag and a topic are the three ways a post is classified, and
 * they share every field but the category's place in its tree. The three
 * interfaces used to declare those thirteen fields three times over - and each
 * also declared an image, which none of the three tables has a column for.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api\Data;

interface TermInterface
{
    /**
     * The record id.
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
     * What it is called.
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
     * Its description, as html.
     *
     * @return string|null
     */
    public function getDescription();

    /**
     * @param string|null $description
     * @return $this
     */
    public function setDescription($description);

    /**
     * The url key it is reached by.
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
     * The store views it belongs to: "0" for all, otherwise a comma-separated list.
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
     * 1 when it is shown, 0 when switched off.
     *
     * @return int|null
     */
    public function getEnabled();

    /**
     * @param int|null $enabled
     * @return $this
     */
    public function setEnabled($enabled);

    /**
     * The page title for search engines.
     *
     * @return string|null
     */
    public function getMetaTitle();

    /**
     * @param string|null $metaTitle
     * @return $this
     */
    public function setMetaTitle($metaTitle);

    /**
     * The meta description.
     *
     * @return string|null
     */
    public function getMetaDescription();

    /**
     * @param string|null $metaDescription
     * @return $this
     */
    public function setMetaDescription($metaDescription);

    /**
     * The meta keywords.
     *
     * @return string|null
     */
    public function getMetaKeywords();

    /**
     * @param string|null $metaKeywords
     * @return $this
     */
    public function setMetaKeywords($metaKeywords);

    /**
     * The robots directive, e.g. INDEX,FOLLOW.
     *
     * @return string|null
     */
    public function getMetaRobots();

    /**
     * @param string|null $metaRobots
     * @return $this
     */
    public function setMetaRobots($metaRobots);

    /**
     * Where it was imported from, if anywhere.
     *
     * @return string|null
     */
    public function getImportSource();

    /**
     * @param string|null $importSource
     * @return $this
     */
    public function setImportSource($importSource);

    /**
     * When it was created.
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
     * When it was last changed.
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
