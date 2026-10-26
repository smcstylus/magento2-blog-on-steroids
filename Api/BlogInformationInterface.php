<?php
/**
 * SMCstylus_Blog – the web API for the blog as a whole.
 *
 * What the web API offers for the blog as a whole. Each method is one route in
 * `etc/webapi.xml`; the addresses are unchanged from when they all hung off a
 * single 46-method interface, so a caller sees no difference.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api;

interface BlogInformationInterface
{
    /**
     * The configuration the storefront runs with.
     *
     * @return \SMCstylus\Blog\Api\Data\BlogConfigInterface
     * @throws InputException
     */
    public function getConfig();

    /**
     * Every month that has posts, with how many.
     *
     * @return \SMCstylus\Blog\Api\Data\MonthlyArchiveInterface[]
     * @throws NoSuchEntityException
     * @throws Exception
     */
    public function getMonthlyArchive();
}
