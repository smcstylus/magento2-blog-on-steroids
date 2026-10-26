<?php
/**
 * SMCstylus_Blog – the web API for the blog as a whole.
 *
 * Serves `BlogInformationInterface` by handing each call to `BlogRepository`, which holds
 * the logic for every entity.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Api;

use SMCstylus\Blog\Api\BlogInformationInterface;

class BlogInformation implements BlogInformationInterface
{
    public function __construct(private readonly BlogRepository $blog)
    {
    }

    public function getConfig()
    {
        return $this->blog->getConfig();
    }

    public function getMonthlyArchive()
    {
        return $this->blog->getMonthlyArchive();
    }
}
