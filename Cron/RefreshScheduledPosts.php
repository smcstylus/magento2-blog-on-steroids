<?php
/**
 * SMCstylus_Blog – scheduled posts appear when their time comes.
 *
 * Blog pages are served from the full-page cache, which a post's save
 * clears and nothing else. A post scheduled for later is filtered out of
 * every list until its publish date, but the cached lists would keep
 * leaving it out until they expired. Every five minutes, while the setting
 * is on, this clears the cache of the posts whose publish date has passed
 * since the last run - Varnish included, through Magento's own
 * `clean_cache_by_tags`.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Cron;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\FlagManager;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\MainCore\Logger\LoggerManager;

class RefreshScheduledPosts
{
    private const FLAG = 'smcblog_scheduled_posts_last_run';

    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly FlagManager $flagManager,
        private readonly PostFactory $postFactory,
        private readonly ManagerInterface $eventManager,
        private readonly CacheInterface $cache,
        private readonly LoggerManager $loggerManager
    ) {
    }

    public function execute(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        // First run: posts that came due in the last few minutes.
        $since = (string)($this->flagManager->getFlagData(self::FLAG) ?: gmdate('Y-m-d H:i:s', time() - 600));

        $connection = $this->resource->getConnection();
        $ids = $connection->fetchCol(
            $connection->select()
                ->from($this->resource->getTableName('smcstylus_blog_post'), ['post_id'])
                ->where('enabled = ?', 1)
                ->where('publish_date > ?', $since)
                ->where('publish_date <= ?', $now)
        );

        foreach ($ids as $id) {
            $post = $this->postFactory->create()->setId((int)$id);
            $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $post]);
            $this->cache->clean($post->getIdentities());
        }
        $this->flagManager->saveFlag(self::FLAG, $now);

        if ($ids) {
            $this->loggerManager->getForModule('SMCstylus_Blog')
                ->info('Scheduled posts now published, cache cleared', ['post_ids' => $ids]);
        }
    }
}
