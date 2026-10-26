<?php
/**
 * SMCstylus_Blog – Model: Data model for AheadWorksM1.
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
use Magento\Framework\Exception\NoSuchEntityException;
use SMCstylus\Blog\Model\CategoryFactory;
use SMCstylus\Blog\Model\CommentFactory;
use SMCstylus\Blog\Model\Config\Source\Comments\Status;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\TagFactory;

/**
 * Class AheadWorksM1
 * @package SMCstylus\Blog\Model\Import
 */
class AheadWorksM1 extends AbstractImport
{
    /**
     * What this source offers for a post.
     */
    private const POST_FIELDS = [
        'name',
        'short_description',
        'post_content',
        'url_key',
        'created_at',
        'updated_at',
        'publish_date',
        'enabled',
        'in_rss',
        'allow_comment',
        'store_ids',
        'meta_robots',
        'meta_keywords',
        'meta_description',
        'author_id',
        'import_source'
    ];

    /**
     * What this source offers for a tag.
     */
    private const TAG_FIELDS = [
        'name',
        'meta_robots',
        'store_ids',
        'enabled',
        'import_source'
    ];

    /**
     * What this source offers for a category.
     */
    private const CATEGORY_FIELDS = [
        'name',
        'url_key',
        'meta_robots',
        'store_ids',
        'enabled',
        'path',
        'meta_description',
        'meta_keywords',
        'import_source'
    ];

    /**
     * AheadworksM1 Post table name
     *
     * @var string
     */
    const TABLE_POST = 'aw_blog';
    /**
     * AheadworksM1 Tag table name
     *
     * @var string
     */
    const TABLE_TAG = 'aw_blog_tags';
    /**
     * AheadworksM1 Category table name
     *
     * @var string
     */
    const TABLE_CATEGORY = 'aw_blog_cat';
    /**
     * AheadworksM1 Comment table name
     *
     * @var string
     */
    const TABLE_COMMENT = 'aw_blog_comment';
    /**
     * AheadworksM1 Category-Post Relationship table name
     *
     * @var string
     */
    const TABLE_CATEGORY_POST = 'aw_blog_post_cat';

    /**
     * Run imports
     *
     * @param array $data
     * @param null $connection
     *
     * @return bool
     * @throws LocalizedException
     */
    public function run($data, $connection)
    {
        // phpcs:disable Magento2.Functions.DiscouragedFunction
        $data['table_prefix'] = $this->sanitizeIdentifier($data['table_prefix'] ?? '');

        mysqli_query($connection, 'SET NAMES "utf8"');

        if ($this->_importPosts($data, $connection) && $data['type'] == $this->_type['aheadworksm1']) {
            $this->_importTags($data, $connection);
            $this->_importCategories($data, $connection);
            $this->_importComments($data, $connection);

            return true;
        }

        return false;
    }

    /**
     * @param array $data
     * @param null $connection
     *
     * @return bool|mixed
     * @throws LocalizedException
     */
    protected function _importPosts($data, $connection)
    {
        // phpcs:disable Magento2.SQL.RawQuery
        $sqlString = "SELECT * FROM `" . $data['table_prefix'] . self::TABLE_POST . "`";
        $result    = mysqli_query($connection, $sqlString);
        $isReplace = true;
        if (!$result) {
            return false;
        }

        $this->_resetRecords();
        /** @var PostFactory $postModel */
        $postModel    = $this->_postFactory->create();
        $oldPostIds   = [];
        $tags         = [];
        $importSource = $data['type'] . '-' . $data['database'];

        /** delete behaviour action */
        if ($data['behaviour'] == 'delete' || $data['behaviour'] == 'replace') {
            $postModel->getResource()->deleteImportItems($data['type']);
            $this->_hasData = true;
            if ($data['behaviour'] == 'delete') {
                $isReplace = false;
            } else {
                $isReplace = true;
            }
        }

        /** fetch all items from import source */
        while ($post = mysqli_fetch_assoc($result)) {
            /** store the source item */
            $imported = $postModel->getResource()->isImported($importSource, $post['post_id']);
            $sourceItems[] = [
                'is_imported'       => $imported,
                'is_duplicated_url' => $postModel->getResource()->isDuplicateUrlKey($post['identifier']),
                'id'                => $post['post_id'],
                'name'              => $post['title'],
                'short_description' => $post['short_content'],
                'post_content'      => $post['post_content'],
                'url_key'           => $this->helperData->generateUrlKey(
                    $postModel->getResource(),
                    $this->ownedBy($postModel, $imported),
                    $post['identifier']
                ),
                'created_at'        => ($post['created_time'] > $this->date->date() || !$post['created_time'])
                    ? ($this->date->date()) : ($post['created_time']),
                'updated_at'        => ($post['update_time']) ?: $this->date->date(),
                'publish_date'      => ($post['created_time']) ?: $this->date->date(),
                'enabled'           => 1,
                'in_rss'            => 0,
                'allow_comment'     => 1,
                'store_ids'         => $this->_storeManager->getStore()->getId(),
                'meta_robots'       => 'INDEX,FOLLOW', //Default value
                'meta_keywords'     => $post['meta_keywords'],
                'meta_description'  => $post['meta_description'],
                'author_id'         => 1,
                'import_source'     => $importSource . '-' . $post['post_id'],
                'tags'              => $post['tags']
            ];
        }

        /** update and replace behaviour action */
        if ($isReplace && isset($sourceItems)) {
            $this->importItems(
                $sourceItems,
                $data,
                $postModel,
                fn($item) => $this->_addPosts($postModel, $item),
                fn($item, $id) => $this->_updatePosts($item, ['post_id = ?' => $id])
            );

            /**
             * Get old post ids
             */
            $oldPostIds = $this->importedIds($postModel, $this->_type['aheadworksm1']);
            mysqli_free_result($result);
        }

        $statistics = $this->_getStatistics('posts', $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_post_ids_collection', $oldPostIds);
        $this->_registry->register('smcstylus_import_post_tags_collection', $tags);
        $this->_registry->register('smcstylus_import_post_statistic', $statistics);

        return true;
    }

    /**
     * @param array $data
     * @param null $connection
     *
     * @return mixed|void
     * @throws NoSuchEntityException
     */
    protected function _importTags($data, $connection)
    {
        $sqlString = "SELECT * FROM `" . $data['table_prefix'] . self::TABLE_TAG . "`";
        $result    = mysqli_query($connection, $sqlString);
        $this->_resetRecords();
        $isReplace = true;
        $oldTagIds = [];

        /** @var TagFactory $tagModel */
        $tagModel     = $this->_tagFactory->create();
        $importSource = $data['type'] . '-' . $data['database'];

        /** delete behaviour action */
        if ($data['behaviour'] == 'delete' || $data['behaviour'] == 'replace') {
            $tagModel->getResource()->deleteImportItems($data['type']);
            $this->_hasData = true;
            if ($data['behaviour'] == 'delete') {
                $isReplace = false;
            } else {
                $isReplace = true;
            }
        }

        /** fetch all items from import source */
        while ($tag = mysqli_fetch_assoc($result)) {
            /** store the source item */
            $sourceItems[] = [
                'is_imported'       => $tagModel->getResource()->isImported($importSource, $tag['id']),
                'is_duplicated_url' => $tagModel->getResource()->isDuplicateUrlKey($tag['tag']),
                'id'                => $tag['id'],
                'name'              => $tag['tag'],
                'meta_robots'       => 'INDEX,FOLLOW',
                'store_ids'         => $this->_storeManager->getStore()->getId(),
                'enabled'           => 1,
                'import_source'     => $importSource . '-' . $tag['id']
            ];
        }

        /** update and replace behaviour action */
        if ($isReplace && isset($sourceItems)) {
            $this->importItems(
                $sourceItems,
                $data,
                $tagModel,
                fn($item) => $this->_addTags($tagModel, $item),
                fn($item, $id) => $this->_updateTags($item, ['tag_id = ?' => $id])
            );
            mysqli_free_result($result);

            /** Store old tag ids */
            $oldTagIds = $this->importedIds($tagModel, $this->_type['aheadworksm1']);
            $tags = $this->_registry->registry('smcstylus_import_post_tags_collection');

            /** Insert post tag relations */
            foreach ($tags as $postId => $tagIds) {
                foreach ($tagIds as $id) {
                    try {
                        $newTagId = array_search($id, $oldTagIds);
                        $this->_resourceConnection->getConnection()
                            ->insert(
                                $this->_resourceConnection->getTableName('smcstylus_blog_post_tag'),
                                ['tag_id' => $newTagId, 'post_id' => $postId, 'position' => 0]
                            );
                    } catch (Exception $e) {
                        $this->logSkipped($e, __FUNCTION__);
                        continue;
                    }
                }
            }
        }

        $statistics = $this->_getStatistics('tags', $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_tag_statistic', $statistics);
    }

    /**
     * @param array $data
     * @param null $connection
     *
     * @return mixed|void
     * @throws LocalizedException
     */
    protected function _importCategories($data, $connection)
    {
        $sqlString = "SELECT * FROM `" . $data["table_prefix"] . self::TABLE_CATEGORY . "`";
        $result    = mysqli_query($connection, $sqlString);
        $isReplace = true;

        /** @var CategoryFactory $categoryModel */
        $categoryModel  = $this->_categoryFactory->create();
        $oldCategoryIds = [];
        $this->_resetRecords();
        $importSource = $data['type'] . '-' . $data['database'];

        /** delete behaviour action */
        if ($data['behaviour'] === 'delete' || $data['behaviour'] === 'replace') {
            $categoryModel->getResource()->deleteImportItems($data['type']);
            $this->_hasData = true;
            $isReplace      = !($data['behaviour'] === 'delete');
        }

        /** fetch all items from import source */
        while ($category = mysqli_fetch_assoc($result)) {
            /** store the source item */
            $imported = $categoryModel->getResource()->isImported($importSource, $category['cat_id']);
            $sourceItems[] = [
                'is_imported'       => $imported,
                'is_duplicated_url' => $categoryModel->getResource()->isDuplicateUrlKey($category['identifier']),
                'id'                => $category['cat_id'],
                'name'              => $category['title'],
                'url_key'           => $this->helperData->generateUrlKey(
                    $categoryModel->getResource(),
                    $this->ownedBy($categoryModel, $imported),
                    $category['identifier']
                ),
                'meta_robots'       => 'INDEX,FOLLOW',
                'store_ids'         => $this->_storeManager->getStore()->getId(),
                'enabled'           => 1,
                'path'              => '1',
                'meta_description'  => $category['meta_description'],
                'meta_keywords'     => $category['meta_keywords'],
                'import_source'     => $importSource . '-' . $category['cat_id']
            ];
        }

        /** update and replace behaviour action */
        if ($isReplace && isset($sourceItems)) {
            $newCategories = $this->importItems(
                $sourceItems,
                $data,
                $categoryModel,
                fn($item) => $this->_addCategories($categoryModel, $item),
                fn($item, $id) => $this->_updateCategories($item, ['category_id = ?' => $id]),
                static fn($item) => $item['url_key'] !== 'root'
            );

            /** Store old category ids */
            $oldCategoryIds = $this->importedIds($categoryModel, $this->_type['aheadworksm1']);

            mysqli_free_result($result);

            $this->_importCategoryPost($data, $connection, $oldCategoryIds, 'smcstylus_blog_post_category');
        }

        $statistics = $this->_getStatistics("categories", $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_category_statistic', $statistics);
    }

    /**
     * Import comments
     *
     * @param array $data
     * @param null $connection
     *
     * @throws LocalizedException
     */
    protected function _importComments($data, $connection)
    {
        // Customers by email, once: each comment asked twice, by API and by model.
        $customers = $this->customerIdsByEmail((int)$this->_storeManager->getWebsite()->getId());
        $sqlString     = "SELECT * FROM `" . $data["table_prefix"] . self::TABLE_COMMENT . "`";
        $result        = mysqli_query($connection, $sqlString);
        $this->_resetRecords();
        $isReplace = true;
        /** @var CommentFactory $commentModel */
        $commentModel  = $this->_commentFactory->create();
        $oldPostIds    = $this->_registry->registry('smcstylus_import_post_ids_collection');
        $importSource  = $data['type'] . '-' . $data['database'];

        /** delete behaviour action */
        if ($data['behaviour'] === 'delete' || $data['behaviour'] === 'replace') {
            $commentModel->getResource()->deleteImportItems($data['type']);
            $this->_hasData = true;
            $isReplace      = !($data['behaviour'] === 'delete');
        }

        /** fetch all items from import source */
        while ($comment = mysqli_fetch_assoc($result)) {
            /** mapping status */
            switch ($comment['status']) {
                case '2':
                    $status = Status::APPROVED;
                    break;
                case '1':
                    $status = Status::PENDING;
                    break;
                default:
                    $status = Status::APPROVED;
            }
            /** search for new post id */
            $newPostId = array_search($comment['post_id'], $oldPostIds);
            /** check if comment author is customer */
            if (!isset($customers[$comment['email']])) {
                $entityId  = 0;
                $userName  = $comment['user'];
                $userEmail = $comment['email'];
            } else {
                /** comment author is guest */
                $entityId  = (int)$customers[$comment['email']];
                $userName  = '';
                $userEmail = '';
            }

            /** store the source item */
            $sourceItems[] = [
                'is_imported'   => $commentModel->getResource()->isImported($importSource, $comment['comment_id']),
                'id'            => $comment['comment_id'],
                'post_id'       => $newPostId,
                'customer_id'     => $entityId,
                'parent_id'      => 0,
                'content'       => $comment['comment'],
                'created_at'    => ($comment['created_time']) ?: $this->date->date(),
                'status'        => $status,
                'store_ids'     => $this->_storeManager->getStore()->getId(),
                'user_name'     => $userName,
                'user_email'    => $userEmail,
                'import_source' => $importSource . '-' . $comment['comment_id']
            ];
        }

        /** update and replace behaviour action */
        if ($isReplace && isset($sourceItems)) {
            foreach ($sourceItems as $comment) {
                /** import actions */
                if ($comment['is_imported']) {
                    /** update comments */
                    $where = ['comment_id = ?' => (int) $comment['is_imported']];
                    $this->_resourceConnection->getConnection()
                        ->update(
                            $this->_resourceConnection->getTableName('smcstylus_blog_comment'),
                            [
                                'post_id'       => $comment['post_id'],
                                'customer_id'     => $comment['customer_id'],
                                'parent_id'     => $comment['parent_id'],
                                'content'       => $comment['content'],
                                'created_at'    => $comment['created_at'],
                                'status'        => $comment['status'],
                                'store_ids'     => $comment['store_ids'],
                                'user_name'     => $comment['user_name'],
                                'user_email'    => $comment['user_email'],
                                'import_source' => $comment['import_source']
                            ],
                            $where
                        );
                    $this->_successCount++;
                    $this->_hasData = true;
                } else {
                    /** add new comments */
                    try {
                        $commentModel->setData([
                            'post_id'       => $comment['post_id'],
                            'customer_id'     => $comment['customer_id'],
                            'parent_id'     => $comment['parent_id'],
                            'content'       => $comment['content'],
                            'created_at'    => $comment['created_at'],
                            'status'        => $comment['status'],
                            'store_ids'     => $comment['store_ids'],
                            'user_name'     => $comment['user_name'],
                            'user_email'    => $comment['user_email'],
                            'import_source' => $comment['import_source']
                        ])->save();
                        $this->_successCount++;
                        $this->_hasData = true;
                    } catch (Exception $e) {
                        $this->logSkipped($e, __FUNCTION__);
                        $this->_errorCount++;
                        $this->_hasData = true;
                        continue;
                    }
                }
            }
            mysqli_free_result($result);
        }

        $statistics = $this->_getStatistics('comments', $this->_successCount, $this->_errorCount, $this->_hasData);
        $this->_registry->register('smcstylus_import_comment_statistic', $statistics);
    }

    // phpcs:disable Magento2.CodeAnalysis.EmptyBlock

    /**
     * @param array $data
     * @param null $connection
     *
     * @return mixed|void
     */
    protected function _importAuthors($data, $connection)
    {
        // TODO: Implement _importAuthors() method.
    }

    /**
     * Import category posts relationships
     *
     * @param array $data
     * @param null $connection
     * @param array $oldCatIds
     * @param string $relationTable
     */
    protected function _importCategoryPost($data, $connection, $oldCatIds, $relationTable)
    {
        $oldPostIds        = $this->_registry->registry('smcstylus_import_post_ids_collection');
        $categoryPostTable = $this->_resourceConnection->getTableName($relationTable);
        foreach ($oldPostIds as $newPostId => $oldPostId) {
            $sqlRelation = "SELECT * FROM `" . $data["table_prefix"]
                . self::TABLE_CATEGORY_POST . "` WHERE `post_id` = '" . $this->escVal($connection, $oldPostId) . "'";
            $result      = mysqli_query($connection, $sqlRelation);
            while ($categoryPost = mysqli_fetch_assoc($result)) {
                $newCategoryId = (array_search($categoryPost['cat_id'], $oldCatIds)) ?: '1';
                try {
                    $this->_resourceConnection->getConnection()->insert($categoryPostTable, [
                        'category_id' => $newCategoryId,
                        'post_id'     => $newPostId,
                        'position'    => 0
                    ]);
                } catch (Exception $e) {
                    $this->logSkipped($e, __FUNCTION__);
                    continue;
                }
            }
        }
    }

    /**
     * Add posts to database
     *
     * @param PostFactory $postModel
     * @param array $post
     */
    private function _addPosts($postModel, $post)
    {
        $this->saveMapped($postModel, $post, self::POST_FIELDS);
    }

    /**
     * Update posts to database
     *
     * @param array $post
     * @param array $where
     */
    private function _updatePosts($post, $where)
    {
        $this->updateMapped('smcstylus_blog_post', $post, ['name', 'short_description', 'post_content', 'url_key', 'created_at', 'updated_at', 'publish_date', 'enabled', 'in_rss', 'allow_comment', 'store_ids', 'meta_robots', 'meta_keywords', 'meta_description', 'author_id', 'import_source'], $where);
        $this->_resourceConnection->getConnection()
            ->delete($this->_resourceConnection
                ->getTableName('smcstylus_blog_post_category'), $where);
        $this->_resourceConnection->getConnection()
            ->delete($this->_resourceConnection
                ->getTableName('smcstylus_blog_post_tag'), $where);
    }

    /**
     * @param TagFactory $tagModel
     * @param array $tag
     */
    private function _addTags($tagModel, $tag)
    {
        $this->saveMapped($tagModel, $tag, self::TAG_FIELDS);
    }

    /**
     * @param array $tag
     * @param array $where
     */
    private function _updateTags($tag, $where)
    {
        $this->updateMapped('smcstylus_blog_tag', $tag, ['name', 'meta_robots', 'store_ids', 'enabled', 'import_source'], $where);
    }

    /**
     * @param CategoryFactory $categoryModel
     * @param array $category
     */
    private function _addCategories($categoryModel, $category)
    {
        $this->saveMapped($categoryModel, $category, self::CATEGORY_FIELDS);
    }

    /**
     * @param array $category
     * @param array $where
     */
    private function _updateCategories($category, $where)
    {
        $this->updateMapped('smcstylus_blog_category', $category, ['name', 'url_key', 'meta_robots', 'store_ids', 'enabled', 'meta_description', 'meta_keywords', 'import_source'], $where);
    }
}
