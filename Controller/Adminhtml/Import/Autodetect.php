<?php
/**
 * SMCstylus_Blog – Controller: Import Autodetect.
 *
 * AJAX endpoint that checks whether Mageplaza Better Blog tables
 * exist in the current Magento database and returns the current
 * DB connection details so the import form can be pre-filled.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Import;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\Blog\Helper\Data as BlogHelper;

/**
 * Class Autodetect
 *
 * Returns JSON:
 * {
 *   "found": true|false,
 *   "counts": { "posts": N, "tags": N, "categories": N, "topics": N, "comments": N, "authors": N },
 *   "db_host": "...", "db_name": "...", "db_user": "...", "table_prefix": "mageplaza_"
 * }
 */
class Autodetect extends Action
{
    /**
     * Without it, any admin user could reach this, blog rights or not.
     */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::import';

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var DeploymentConfig
     */
    private $deploymentConfig;

    /**
     * @var BlogHelper
     */
    private $blogHelper;

    /**
     * @param Context            $context
     * @param ResourceConnection $resourceConnection
     * @param DeploymentConfig   $deploymentConfig
     * @param BlogHelper         $blogHelper
     */
    public function __construct(
        Context $context,
        ResourceConnection $resourceConnection,
        DeploymentConfig $deploymentConfig,
        BlogHelper $blogHelper
    ) {
        parent::__construct($context);
        $this->resourceConnection = $resourceConnection;
        $this->deploymentConfig   = $deploymentConfig;
        $this->blogHelper         = $blogHelper;
    }

    /**
     * @return \Magento\Framework\App\ResponseInterface
     */
    public function execute()
    {
        $conn = $this->resourceConnection->getConnection();

        // Check for the main Mageplaza post table
        $postTable = $this->resourceConnection->getTableName('mageplaza_blog_post');
        $found     = $conn->isTableExists($postTable);

        if (!$found) {
            $result = ['found' => false, 'message' => __('Mageplaza Better Blog tables were not found in the current database.')];
            return $this->getResponse()->representJson(BlogHelper::jsonEncode($result));
        }

        // Count records per entity
        $counts = [];
        $tables = [
            'posts'      => 'mageplaza_blog_post',
            'tags'       => 'mageplaza_blog_tag',
            'categories' => 'mageplaza_blog_category',
            'topics'     => 'mageplaza_blog_topic',
            'comments'   => 'mageplaza_blog_comment',
            'authors'    => 'mageplaza_blog_author',
        ];
        foreach ($tables as $key => $table) {
            $fullTable = $this->resourceConnection->getTableName($table);
            if ($conn->isTableExists($fullTable)) {
                $counts[$key] = (int) $conn->fetchOne(
                    $conn->select()->from($fullTable, ['COUNT(*)'])
                );
            } else {
                $counts[$key] = 0;
            }
        }

        // Read connection details from deployment config to pre-fill the form
        $dbConfig = $this->deploymentConfig->get('db/connection/default') ?? [];

        $result = [
            'found'        => true,
            'counts'       => $counts,
            'db_host'      => $dbConfig['host'] ?? 'localhost',
            'db_name'      => $dbConfig['dbname'] ?? '',
            'db_user'      => $dbConfig['username'] ?? '',
            'table_prefix' => 'mageplaza_',
            'message'      => __(
                'Found: %1 posts, %2 tags, %3 categories, %4 topics, %5 comments, %6 authors.',
                $counts['posts'],
                $counts['tags'],
                $counts['categories'],
                $counts['topics'],
                $counts['comments'],
                $counts['authors']
            ),
        ];

        return $this->getResponse()->representJson(BlogHelper::jsonEncode($result));
    }
}
