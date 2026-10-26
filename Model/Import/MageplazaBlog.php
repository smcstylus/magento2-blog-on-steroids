<?php
/**
 * SMCstylus_Blog – Import: Mageplaza Better Blog [Magento 2].
 *
 * Imports all blog data from an existing Mageplaza Better Blog
 * installation that shares the same Magento database.
 * Because the Mageplaza schema is identical to ours, every
 * column maps 1-to-1 with no transformation needed.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Import;

use Exception;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Blog\Model\Author;
use SMCstylus\Blog\Model\Category;
use SMCstylus\Blog\Model\Comment;
use SMCstylus\Blog\Model\Post;
use SMCstylus\Blog\Model\Tag;
use SMCstylus\Blog\Model\Topic;

/**
 * Class MageplazaBlog
 * Imports from Mageplaza Better Blog tables (mageplaza_blog_*)
 * that reside in the same Magento database instance.
 *
 * @package SMCstylus\Blog\Model\Import
 */
class MageplazaBlog extends AbstractImport
{
    // ---------------------------------------------------------------
    // Source table names (without DB prefix)
    // ---------------------------------------------------------------
    const TABLE_POST          = 'mageplaza_blog_post';
    const TABLE_TAG           = 'mageplaza_blog_tag';
    const TABLE_POST_TAG      = 'mageplaza_blog_post_tag';
    const TABLE_TOPIC         = 'mageplaza_blog_topic';
    const TABLE_POST_TOPIC    = 'mageplaza_blog_post_topic';
    const TABLE_CATEGORY      = 'mageplaza_blog_category';
    const TABLE_POST_CATEGORY = 'mageplaza_blog_post_category';
    const TABLE_COMMENT       = 'mageplaza_blog_comment';
    const TABLE_AUTHOR        = 'mageplaza_blog_author';

    /**
     * Run the full import from Mageplaza Better Blog.
     * The $connection parameter is accepted for interface compatibility
     * but ignored – we use ResourceConnection (same DB).
     *
     * @param array      $data       Form data (behaviour, expand_behaviour, …)
     * @param mixed|null $connection Unused – kept for parent compatibility
     *
     * @return bool
     * @throws LocalizedException
     */
    public function run($data, $connection)
    {
        $type = $data['type'] ?? '';
        if ($type !== $this->_type[self::TYPE_KEY]) {
            return false;
        }

        $this->_importAuthors($data, null);
        $this->_importPosts($data, null);
        $this->_importTags($data, null);
        $this->_importTopics($data, null);
        $this->_importCategories($data, null);
        $this->_importComments($data, null);

        return true;
    }

    // ---------------------------------------------------------------
    // Helper – type key in the _type map
    // ---------------------------------------------------------------
    const TYPE_KEY = 'mageplaza_better_blog';

    // ---------------------------------------------------------------
    // Internal helpers
    // ---------------------------------------------------------------

    /**
     * Build import-source identifier string.
     */
    private function _importSource(array $data): string
    {
        return self::TYPE_KEY . '-mageplaza';
    }

    /**
     * Execute a SELECT query on the current DB and return all rows.
     *
     * @param string $table Full table name (with Magento DB prefix applied by ResourceConnection)
     * @return array
     */
    private function _fetchAll(string $table): array
    {
        $conn = $this->_resourceConnection->getConnection();
        $select = $conn->select()->from($table);
        return $conn->fetchAll($select);
    }

    /**
     * Check if a table exists in the current database.
     *
     * @param string $tableName
     * @return bool
     */
    public function tableExists(string $tableName): bool
    {
        $conn = $this->_resourceConnection->getConnection();
        return $conn->isTableExists($tableName);
    }

    // ---------------------------------------------------------------
    // Authors
    // ---------------------------------------------------------------

    /**
     * @inheritdoc
     * @throws LocalizedException
     */
    protected function _importAuthors($data, $connection)
    {
        $sourceTable  = $this->_resourceConnection->getTableName(self::TABLE_AUTHOR);
        if (!$this->tableExists($sourceTable)) {
            $statistics = $this->_getStatistics('authors', 0, 0, false);
            $this->_registry->register('smcstylus_import_user_statistic', $statistics);
            return;
        }

        $rows         = $this->_fetchAll($sourceTable);
        $importSource = $this->_importSource($data);
        $this->_resetRecords();

        /** @var Author $authorModel */
        $authorModel = $this->authorFactory->create();

        if ($data['behaviour'] === 'delete' || $data['behaviour'] === 'replace') {
            $authorModel->getResource()->deleteImportItems(self::TYPE_KEY);
            $this->_hasData = true;
        }

        foreach ($rows as $row) {
            $srcId   = $row['user_id'];
            $srcKey  = $row['url_key'] ?? '';
            $isImp   = $authorModel->getResource()->isImported($importSource, $srcId);
            $isDupUrl = $authorModel->getResource()->isDuplicateUrlKey($srcKey);

            $authorData = [
                'name'              => $row['name'] ?? '',
                'url_key'           => $this->helperData->generateUrlKey(
                    $authorModel->getResource(),
                    $authorModel,
                    $srcKey ?: 'author-' . $srcId
                ),
                'image'             => $row['image'] ?? null,
                'short_description' => $row['short_description'] ?? null,
                'facebook_link'     => $row['facebook_link'] ?? null,
                'twitter_link'      => $row['twitter_link'] ?? null,
                'status'            => (int) ($row['status'] ?? 1),
                'type'              => (int) ($row['type'] ?? 0),
                'customer_id'       => (int) ($row['customer_id'] ?? 0),
                'email'             => $row['email'] ?? null,
                'import_source'     => $importSource . '-' . $srcId,
            ];

            try {
                if ($isImp) {
                    if ($isDupUrl !== null || $data['expand_behaviour'] == '1') {
                        $where = ['user_id = ?' => (int) $isImp];
                        $this->_resourceConnection->getConnection()->update(
                            $this->_resourceConnection->getTableName('smcstylus_blog_author'),
                            $authorData,
                            $where
                        );
                    } else {
                        $authorModel->load($isImp)->setImportSource('')->save();
                        $authorModel->setData($authorData)->save();
                    }
                } else {
                    if ($data['behaviour'] === 'update'
                        && $data['expand_behaviour'] == '1'
                        && $isDupUrl !== null) {
                        $where = ['user_id = ?' => (int) $isDupUrl];
                        $this->_resourceConnection->getConnection()->update(
                            $this->_resourceConnection->getTableName('smcstylus_blog_author'),
                            $authorData,
                            $where
                        );
                    } else {
                        $authorModel->setData($authorData)->save();
                    }
                }
                $this->_successCount++;
                $this->_hasData = true;
            } catch (Exception $e) {
                $this->logSkipped($e, __FUNCTION__);
                $this->_errorCount++;
                $this->_hasData = true;
            }
        }

        $statistics = $this->_getStatistics('authors', $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_user_statistic', $statistics);
    }

    // ---------------------------------------------------------------
    // Posts
    // ---------------------------------------------------------------

    /**
     * @inheritdoc
     * @throws LocalizedException
     */
    protected function _importPosts($data, $connection)
    {
        $sourceTable  = $this->_resourceConnection->getTableName(self::TABLE_POST);
        if (!$this->tableExists($sourceTable)) {
            $statistics = $this->_getStatistics('posts', 0, 0, false);
            $this->_registry->register('smcstylus_import_post_statistic', $statistics);
            $this->_registry->register('smcstylus_import_post_ids_collection', []);
            return false;
        }

        $rows         = $this->_fetchAll($sourceTable);
        $importSource = $this->_importSource($data);
        $this->_resetRecords();
        $oldPostIds   = [];

        /** @var Post $postModel */
        $postModel = $this->_postFactory->create();

        if ($data['behaviour'] === 'delete' || $data['behaviour'] === 'replace') {
            $postModel->getResource()->deleteImportItems(self::TYPE_KEY);
            $this->_hasData = true;
        }

        foreach ($rows as $row) {
            $srcId   = $row['post_id'];
            $srcKey  = $row['url_key'] ?? '';
            $isImp   = $postModel->getResource()->isImported($importSource, $srcId);
            $isDupUrl = $postModel->getResource()->isDuplicateUrlKey($srcKey);

            // Mageplaza schema == SMCstylus schema: direct column mapping
            $postData = [
                'name'              => $row['name'] ?? '',
                'short_description' => $row['short_description'] ?? null,
                'post_content'      => $row['post_content'] ?? null,
                'store_ids'         => $this->_storeManager->getStore()->getId(),
                'image'             => $row['image'] ?? null,
                'enabled'           => (int) ($row['enabled'] ?? 1),
                'url_key'           => $this->helperData->generateUrlKey(
                    $postModel->getResource(),
                    $postModel,
                    $srcKey ?: 'post-' . $srcId
                ),
                'in_rss'            => (int) ($row['in_rss'] ?? 0),
                'allow_comment'     => (int) ($row['allow_comment'] ?? 1),
                'meta_title'        => $row['meta_title'] ?? null,
                'meta_description'  => $row['meta_description'] ?? null,
                'meta_keywords'     => $row['meta_keywords'] ?? null,
                'meta_robots'       => $row['meta_robots'] ?? 'INDEX,FOLLOW',
                'publish_date'      => $row['publish_date'] ?? $this->date->date(),
                'layout'            => $row['layout'] ?? null,
                'import_source'     => $importSource . '-' . $srcId,
            ];

            try {
                if ($isImp) {
                    if ($isDupUrl !== null || $data['expand_behaviour'] == '1') {
                        $where = ['post_id = ?' => (int) $isImp];
                        $this->_updatePosts($postData, $where);
                    } else {
                        $postModel->load($isImp)->setImportSource('')->save();
                        $this->_addPosts($postModel, $postData);
                    }
                } else {
                    if ($data['behaviour'] === 'update'
                        && $data['expand_behaviour'] == '1'
                        && $isDupUrl !== null) {
                        $where = ['post_id = ?' => (int) $isDupUrl];
                        $this->_updatePosts($postData, $where);
                    } else {
                        $this->_addPosts($postModel, $postData);
                    }
                }
                $this->_successCount++;
                $this->_hasData = true;
            } catch (Exception $e) {
                $this->logSkipped($e, __FUNCTION__);
                $this->_errorCount++;
                $this->_hasData = true;
            }
        }

        // Build old→new post ID map for relation tables
        foreach ($postModel->getCollection() as $item) {
            if ($item->getImportSource() !== null) {
                $parts      = explode('-', $item->getImportSource());
                $importType = array_shift($parts);
                if ($importType === self::TYPE_KEY) {
                    $oldPostIds[$item->getId()] = array_pop($parts);
                }
            }
        }

        $statistics = $this->_getStatistics('posts', $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_post_statistic', $statistics);
        $this->_registry->register('smcstylus_import_post_ids_collection', $oldPostIds);

        return true;
    }

    /**
     * @param array $postData
     * @param array $where
     */
    protected function _updatePosts(array $postData, array $where): void
    {
        $this->_resourceConnection->getConnection()->update(
            $this->_resourceConnection->getTableName('smcstylus_blog_post'),
            $postData,
            $where
        );
    }

    /**
     * @param Post  $postModel
     * @param array $postData
     * @throws Exception
     */
    protected function _addPosts(Post $postModel, array $postData): void
    {
        $postModel->setData($postData)->save();
    }

    // ---------------------------------------------------------------
    // Tags
    // ---------------------------------------------------------------

    /**
     * @inheritdoc
     */
    protected function _importTags($data, $connection)
    {
        $sourceTable  = $this->_resourceConnection->getTableName(self::TABLE_TAG);
        $linkTable    = $this->_resourceConnection->getTableName(self::TABLE_POST_TAG);
        if (!$this->tableExists($sourceTable)) {
            $statistics = $this->_getStatistics('tags', 0, 0, false);
            $this->_registry->register('smcstylus_import_tag_statistic', $statistics);
            return;
        }

        $rows         = $this->_fetchAll($sourceTable);
        $importSource = $this->_importSource($data);
        $this->_resetRecords();
        $oldTagIds    = [];

        /** @var Tag $tagModel */
        $tagModel = $this->_tagFactory->create();

        if ($data['behaviour'] === 'delete' || $data['behaviour'] === 'replace') {
            $tagModel->getResource()->deleteImportItems(self::TYPE_KEY);
            $this->_hasData = true;
        }

        foreach ($rows as $row) {
            $srcId   = $row['tag_id'];
            $srcKey  = $row['url_key'] ?? '';
            $isImp   = $tagModel->getResource()->isImported($importSource, $srcId);
            $isDupUrl = $tagModel->getResource()->isDuplicateUrlKey($srcKey);

            $tagData = [
                'name'             => $row['name'] ?? '',
                'url_key'          => $this->helperData->generateUrlKey(
                    $tagModel->getResource(),
                    $tagModel,
                    $srcKey ?: 'tag-' . $srcId
                ),
                'description'      => $row['description'] ?? null,
                'store_ids'        => $this->_storeManager->getStore()->getId(),
                'enabled'          => (int) ($row['enabled'] ?? 1),
                'meta_title'       => $row['meta_title'] ?? null,
                'meta_description' => $row['meta_description'] ?? null,
                'meta_keywords'    => $row['meta_keywords'] ?? null,
                'import_source'    => $importSource . '-' . $srcId,
            ];

            try {
                if ($isImp) {
                    if ($isDupUrl !== null || $data['expand_behaviour'] == '1') {
                        $where = ['tag_id = ?' => (int) $isImp];
                        $this->_resourceConnection->getConnection()->update(
                            $this->_resourceConnection->getTableName('smcstylus_blog_tag'),
                            $tagData,
                            $where
                        );
                    } else {
                        $tagModel->load($isImp)->setImportSource('')->save();
                        $tagModel->setData($tagData)->save();
                    }
                } else {
                    if ($data['behaviour'] === 'update'
                        && $data['expand_behaviour'] == '1'
                        && $isDupUrl !== null) {
                        $where = ['tag_id = ?' => (int) $isDupUrl];
                        $this->_resourceConnection->getConnection()->update(
                            $this->_resourceConnection->getTableName('smcstylus_blog_tag'),
                            $tagData,
                            $where
                        );
                    } else {
                        $tagModel->setData($tagData)->save();
                    }
                }
                $this->_successCount++;
                $this->_hasData = true;
            } catch (Exception $e) {
                $this->logSkipped($e, __FUNCTION__);
                $this->_errorCount++;
                $this->_hasData = true;
            }
        }

        // Build old→new tag ID map
        foreach ($tagModel->getCollection() as $item) {
            if ($item->getImportSource() !== null) {
                $parts      = explode('-', $item->getImportSource());
                $importType = array_shift($parts);
                if ($importType === self::TYPE_KEY) {
                    $oldTagIds[$item->getId()] = array_pop($parts);
                }
            }
        }

        // Import post↔tag relations
        if ($this->tableExists($linkTable) && !empty($oldTagIds)) {
            $oldPostIds  = $this->_registry->registry('smcstylus_import_post_ids_collection') ?? [];
            $destTable   = $this->_resourceConnection->getTableName('smcstylus_blog_post_tag');
            $linkRows    = $this->_fetchAll($linkTable);

            foreach ($linkRows as $link) {
                $newPostId = array_search($link['post_id'], $oldPostIds);
                $newTagId  = array_search($link['tag_id'], $oldTagIds);
                if ($newPostId === false || $newTagId === false) {
                    continue;
                }
                try {
                    $this->_resourceConnection->getConnection()->insertIgnore($destTable, [
                        'tag_id'   => $newTagId,
                        'post_id'  => $newPostId,
                        'position' => (int) ($link['position'] ?? 0),
                    ]);
                } catch (Exception $e) {
                    $this->logSkipped($e, __FUNCTION__);
                    continue;
                }
            }
        }

        $statistics = $this->_getStatistics('tags', $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_tag_statistic', $statistics);
    }

    // ---------------------------------------------------------------
    // Topics
    // ---------------------------------------------------------------

    /**
     * Import topics (Mageplaza topics → SMCstylus topics).
     */
    protected function _importTopics($data, $connection)
    {
        $sourceTable  = $this->_resourceConnection->getTableName(self::TABLE_TOPIC);
        $linkTable    = $this->_resourceConnection->getTableName(self::TABLE_POST_TOPIC);
        if (!$this->tableExists($sourceTable)) {
            return;
        }

        $rows         = $this->_fetchAll($sourceTable);
        $importSource = $this->_importSource($data);
        $oldTopicIds  = [];

        /** @var Topic $topicModel */
        $topicModel = $this->_topicFactory->create();

        if ($data['behaviour'] === 'delete' || $data['behaviour'] === 'replace') {
            $topicModel->getResource()->deleteImportItems(self::TYPE_KEY);
        }

        foreach ($rows as $row) {
            $srcId   = $row['topic_id'];
            $srcKey  = $row['url_key'] ?? '';
            $isImp   = $topicModel->getResource()->isImported($importSource, $srcId);

            $topicData = [
                'name'             => $row['name'] ?? '',
                'url_key'          => $this->helperData->generateUrlKey(
                    $topicModel->getResource(),
                    $topicModel,
                    $srcKey ?: 'topic-' . $srcId
                ),
                'description'      => $row['description'] ?? null,
                'store_ids'        => $this->_storeManager->getStore()->getId(),
                'enabled'          => (int) ($row['enabled'] ?? 1),
                'meta_title'       => $row['meta_title'] ?? null,
                'meta_description' => $row['meta_description'] ?? null,
                'meta_keywords'    => $row['meta_keywords'] ?? null,
                'meta_robots'      => $row['meta_robots'] ?? 'INDEX,FOLLOW',
                'import_source'    => $importSource . '-' . $srcId,
            ];

            try {
                if ($isImp) {
                    $topicModel->load($isImp)->addData($topicData)->save();
                } else {
                    $topicModel->setData($topicData)->save();
                }
            } catch (Exception $e) {
                $this->logSkipped($e, __FUNCTION__);
                continue;
            }
        }

        // Build old→new topic ID map
        foreach ($topicModel->getCollection() as $item) {
            if ($item->getImportSource() !== null) {
                $parts      = explode('-', $item->getImportSource());
                $importType = array_shift($parts);
                if ($importType === self::TYPE_KEY) {
                    $oldTopicIds[$item->getId()] = array_pop($parts);
                }
            }
        }

        // Import post↔topic relations
        if ($this->tableExists($linkTable) && !empty($oldTopicIds)) {
            $oldPostIds = $this->_registry->registry('smcstylus_import_post_ids_collection') ?? [];
            $destTable  = $this->_resourceConnection->getTableName('smcstylus_blog_post_topic');
            $linkRows   = $this->_fetchAll($linkTable);

            foreach ($linkRows as $link) {
                $newPostId  = array_search($link['post_id'], $oldPostIds);
                $newTopicId = array_search($link['topic_id'], $oldTopicIds);
                if ($newPostId === false || $newTopicId === false) {
                    continue;
                }
                try {
                    $this->_resourceConnection->getConnection()->insertIgnore($destTable, [
                        'topic_id' => $newTopicId,
                        'post_id'  => $newPostId,
                        'position' => (int) ($link['position'] ?? 0),
                    ]);
                } catch (Exception $e) {
                    $this->logSkipped($e, __FUNCTION__);
                    continue;
                }
            }
        }
    }

    // ---------------------------------------------------------------
    // Categories
    // ---------------------------------------------------------------

    /**
     * @inheritdoc
     */
    protected function _importCategories($data, $connection)
    {
        $sourceTable  = $this->_resourceConnection->getTableName(self::TABLE_CATEGORY);
        $linkTable    = $this->_resourceConnection->getTableName(self::TABLE_POST_CATEGORY);
        if (!$this->tableExists($sourceTable)) {
            $statistics = $this->_getStatistics('categories', 0, 0, false);
            $this->_registry->register('smcstylus_import_category_statistic', $statistics);
            return;
        }

        $rows          = $this->_fetchAll($sourceTable);
        $importSource  = $this->_importSource($data);
        $this->_resetRecords();
        $oldCategoryIds = [];

        /** @var Category $categoryModel */
        $categoryModel = $this->_categoryFactory->create();

        if ($data['behaviour'] === 'delete' || $data['behaviour'] === 'replace') {
            $categoryModel->getResource()->deleteImportItems(self::TYPE_KEY);
            $this->_hasData = true;
        }

        foreach ($rows as $row) {
            $srcId   = $row['category_id'];
            $srcKey  = $row['url_key'] ?? '';
            $isImp   = $categoryModel->getResource()->isImported($importSource, $srcId);
            $isDupUrl = $categoryModel->getResource()->isDuplicateUrlKey($srcKey);

            $categoryData = [
                'name'             => $row['name'] ?? '',
                'url_key'          => $this->helperData->generateUrlKey(
                    $categoryModel->getResource(),
                    $categoryModel,
                    $srcKey ?: 'category-' . $srcId
                ),
                'description'      => $row['description'] ?? null,
                'store_ids'        => $this->_storeManager->getStore()->getId(),
                'enabled'          => (int) ($row['enabled'] ?? 1),
                'meta_title'       => $row['meta_title'] ?? null,
                'meta_description' => $row['meta_description'] ?? null,
                'meta_keywords'    => $row['meta_keywords'] ?? null,
                'meta_robots'      => $row['meta_robots'] ?? 'INDEX,FOLLOW',
                'parent_id'        => (int) ($row['parent_id'] ?? 0),
                'path'             => $row['path'] ?? '1',
                'position'         => (int) ($row['position'] ?? 0),
                'level'            => (int) ($row['level'] ?? 1),
                'children_count'   => (int) ($row['children_count'] ?? 0),
                'import_source'    => $importSource . '-' . $srcId,
            ];

            try {
                if ($isImp) {
                    if ($isDupUrl !== null || $data['expand_behaviour'] == '1') {
                        $where = ['category_id = ?' => (int) $isImp];
                        $this->_resourceConnection->getConnection()->update(
                            $this->_resourceConnection->getTableName('smcstylus_blog_category'),
                            $categoryData,
                            $where
                        );
                    } else {
                        $categoryModel->load($isImp)->setImportSource('')->save();
                        $categoryModel->setData($categoryData)->save();
                    }
                } else {
                    if ($data['behaviour'] === 'update'
                        && $data['expand_behaviour'] == '1'
                        && $isDupUrl !== null) {
                        $where = ['category_id = ?' => (int) $isDupUrl];
                        $this->_resourceConnection->getConnection()->update(
                            $this->_resourceConnection->getTableName('smcstylus_blog_category'),
                            $categoryData,
                            $where
                        );
                    } else {
                        $categoryModel->setData($categoryData)->save();
                    }
                }
                $this->_successCount++;
                $this->_hasData = true;
            } catch (Exception $e) {
                $this->logSkipped($e, __FUNCTION__);
                $this->_errorCount++;
                $this->_hasData = true;
            }
        }

        // Build old→new category ID map
        foreach ($categoryModel->getCollection() as $item) {
            if ($item->getImportSource() !== null) {
                $parts      = explode('-', $item->getImportSource());
                $importType = array_shift($parts);
                if ($importType === self::TYPE_KEY) {
                    $oldCategoryIds[$item->getId()] = array_pop($parts);
                }
            }
        }

        // Import post↔category relations
        if ($this->tableExists($linkTable) && !empty($oldCategoryIds)) {
            $oldPostIds = $this->_registry->registry('smcstylus_import_post_ids_collection') ?? [];
            $destTable  = $this->_resourceConnection->getTableName('smcstylus_blog_post_category');
            $linkRows   = $this->_fetchAll($linkTable);

            foreach ($linkRows as $link) {
                $newPostId     = array_search($link['post_id'], $oldPostIds);
                $newCategoryId = array_search($link['category_id'], $oldCategoryIds);
                if ($newPostId === false || $newCategoryId === false) {
                    continue;
                }
                try {
                    $this->_resourceConnection->getConnection()->insertIgnore($destTable, [
                        'category_id' => $newCategoryId,
                        'post_id'     => $newPostId,
                        'position'    => (int) ($link['position'] ?? 0),
                    ]);
                } catch (Exception $e) {
                    $this->logSkipped($e, __FUNCTION__);
                    continue;
                }
            }
        }

        $statistics = $this->_getStatistics('categories', $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_category_statistic', $statistics);
    }

    // ---------------------------------------------------------------
    // Comments
    // ---------------------------------------------------------------

    /**
     * @inheritdoc
     */
    protected function _importComments($data, $connection)
    {
        $sourceTable  = $this->_resourceConnection->getTableName(self::TABLE_COMMENT);
        if (!$this->tableExists($sourceTable)) {
            $statistics = $this->_getStatistics('comments', 0, 0, false);
            $this->_registry->register('smcstylus_import_comment_statistic', $statistics);
            return;
        }

        $rows         = $this->_fetchAll($sourceTable);
        $importSource = $this->_importSource($data);
        $this->_resetRecords();
        $oldPostIds   = $this->_registry->registry('smcstylus_import_post_ids_collection') ?? [];

        /** @var Comment $commentModel */
        $commentModel = $this->_commentFactory->create();

        if ($data['behaviour'] === 'delete' || $data['behaviour'] === 'replace') {
            $commentModel->getResource()->deleteImportItems(self::TYPE_KEY);
            $this->_hasData = true;
        }

        foreach ($rows as $row) {
            $srcId    = $row['comment_id'];
            $srcPostId = $row['post_id'];
            $isImp    = $commentModel->getResource()->isImported($importSource, $srcId);
            $newPostId = array_search($srcPostId, $oldPostIds);

            if ($newPostId === false) {
                // post wasn't imported – skip
                continue;
            }

            $commentData = [
                'post_id'     => $newPostId,
                'customer_id' => (int) ($row['entity_id'] ?? 0),
                'parent_id'   => (int) ($row['reply_id'] ?? 0),
                'content'     => $row['content'] ?? '',
                'created_at'  => $row['created_at'] ?? $this->date->date(),
                'status'      => (int) ($row['status'] ?? 3),
                'store_ids'   => $this->_storeManager->getStore()->getId(),
                'user_name'   => $row['user_name'] ?? null,
                'user_email'  => $row['user_email'] ?? null,
                'import_source' => $importSource . '-' . $srcId,
            ];

            try {
                if ($isImp) {
                    $where = ['comment_id = ?' => (int) $isImp];
                    $this->_resourceConnection->getConnection()->update(
                        $this->_resourceConnection->getTableName('smcstylus_blog_comment'),
                        $commentData,
                        $where
                    );
                } else {
                    $commentModel->setData($commentData)->save();
                }
                $this->_successCount++;
                $this->_hasData = true;
            } catch (Exception $e) {
                $this->logSkipped($e, __FUNCTION__);
                $this->_errorCount++;
                $this->_hasData = true;
            }
        }

        $statistics = $this->_getStatistics('comments', $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_comment_statistic', $statistics);
    }
}
