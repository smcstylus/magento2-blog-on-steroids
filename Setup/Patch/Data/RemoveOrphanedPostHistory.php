<?php
/**
 * SMCstylus_Blog – Data patch: clear revisions of deleted posts.
 *
 * Every table that hangs off a post - its tags, topics, categories, products,
 * traffic, likes and comments - has a foreign key that cascades when the post
 * is deleted. `smcstylus_blog_post_history` was the one that did not, so a
 * post deleted for good left its revisions behind for ever. They are invisible
 * (nothing lists a revision of a post that is gone), they grow without limit,
 * and `Controller\Post\Preview` would load one and try to render a post that
 * no longer exists.
 *
 * The resource model now removes a post's revisions when the post itself is
 * removed. This clears what the years without that left behind.
 *
 * A revision is only orphaned once its post has been deleted for good -
 * moving a post to the bin is a save, not a delete, so a binned post keeps
 * both its row and its history and nothing here touches it.
 *
 * Safe to run again: it deletes only rows whose post is already missing.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class RemoveOrphanedPostHistory implements DataPatchInterface
{
    public function __construct(private readonly ModuleDataSetupInterface $moduleDataSetup)
    {
    }

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $history = $this->moduleDataSetup->getTable('smcstylus_blog_post_history');
        $post = $this->moduleDataSetup->getTable('smcstylus_blog_post');

        $connection->query(
            "DELETE h FROM `{$history}` h LEFT JOIN `{$post}` p ON p.post_id = h.post_id WHERE p.post_id IS NULL"
        );

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
