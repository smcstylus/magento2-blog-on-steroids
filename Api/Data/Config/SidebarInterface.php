<?php
/**
 * SMCstylus_Blog – the sidebar part of the blog configuration.
 *
 * What the web API reads and writes. A value object with nothing but
 * accessors, so its interface is all the API needs to know about it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api\Data\Config;

interface SidebarInterface
{
    /**
     * How many posts "Recent" shows.
     *
     * @return int|null
     */
    public function getNumberRecent();

    /**
     * @param int|null $value
     * @return $this
     */
    public function setNumberRecent($value);

    /**
     * How many posts "Most viewed" shows.
     *
     * @return int|null
     */
    public function getNumberMostView();

    /**
     * @param int|null $value
     * @return $this
     */
    public function setNumberMostView($value);
}
