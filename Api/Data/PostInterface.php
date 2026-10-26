<?php
/**
 * SMCstylus_Blog – a post, as the web API reads and writes it.
 *
 * The post's own columns, its relations as lists of ids, and three values
 * that are worked out rather than stored: the author's name and address and
 * the view count.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api\Data;

interface PostInterface
{
    /**
     * The post id.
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
     * The title.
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
     * The summary shown in lists, as html.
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
     * The body, as html.
     *
     * @return string|null
     */
    public function getPostContent();

    /**
     * @param string|null $postContent
     * @return $this
     */
    public function setPostContent($postContent);

    /**
     * The featured image, relative to the media folder.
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
     * 1 when published, 0 when switched off.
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
     * 1 when it appears in the RSS feed.
     *
     * @return int|null
     */
    public function getInRss();

    /**
     * @param int|null $inRss
     * @return $this
     */
    public function setInRss($inRss);

    /**
     * 1 when comments are open on it.
     *
     * @return int|null
     */
    public function getAllowComment();

    /**
     * @param int|null $allowComment
     * @return $this
     */
    public function setAllowComment($allowComment);

    /**
     * The page layout it asks for.
     *
     * @return string|null
     */
    public function getLayout();

    /**
     * @param string|null $layout
     * @return $this
     */
    public function setLayout($layout);

    /**
     * When it goes, or went, live.
     *
     * @return string|null
     */
    public function getPublishDate();

    /**
     * @param string|null $publishDate
     * @return $this
     */
    public function setPublishDate($publishDate);

    /**
     * The author it belongs to.
     *
     * @return int|null
     */
    public function getAuthorId();

    /**
     * @param int|null $authorId
     * @return $this
     */
    public function setAuthorId($authorId);

    /**
     * The administrator who last changed it.
     *
     * @return int|null
     */
    public function getModifierId();

    /**
     * @param int|null $modifierId
     * @return $this
     */
    public function setModifierId($modifierId);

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

    /**
     * The categories it is filed under.
     *
     * @return int[]|null
     */
    public function getCategoryIds();

    /**
     * @param int[]|null $categoryIds
     * @return $this
     */
    public function setCategoryIds($categoryIds);

    /**
     * The tags it carries.
     *
     * @return int[]|null
     */
    public function getTagIds();

    /**
     * @param int[]|null $tagIds
     * @return $this
     */
    public function setTagIds($tagIds);

    /**
     * The topics it belongs to.
     *
     * @return int[]|null
     */
    public function getTopicIds();

    /**
     * @param int[]|null $topicIds
     * @return $this
     */
    public function setTopicIds($topicIds);

    /**
     * The author's display name.
     *
     * @return string|null
     */
    public function getAuthorName();

    /**
     * The address of the author's page.
     *
     * @return string|null
     */
    public function getAuthorUrl();

    /**
     * How many times it has been read.
     *
     * @return int
     */
    public function getViewTraffic();
}
