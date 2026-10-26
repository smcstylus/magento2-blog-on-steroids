<?php
/**
 * SMCstylus_Blog – the cache tag a record answers to.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Concern;

/**
 * Pages showing a record are cached under `<CACHE_TAG>_<id>`; saving the
 * record clears them.
 */
trait CacheIdentity
{
    public function getIdentities()
    {
        return [static::CACHE_TAG . '_' . $this->getId()];
    }
}
