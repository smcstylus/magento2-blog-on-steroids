<?php
/**
 * SMCstylus_Blog – the blog configuration, as the /config route answers it.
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

namespace SMCstylus\Blog\Api\Data;

interface BlogConfigInterface
{
    /**
     * Name, menu link, author display, layout, colour.
     *
     * @return \SMCstylus\Blog\Api\Data\Config\GeneralInterface|null
     */
    public function getGeneral();

    /**
     * @param \SMCstylus\Blog\Api\Data\Config\GeneralInterface|null $value
     * @return $this
     */
    public function setGeneral($value);

    /**
     * How many posts the sidebar lists show.
     *
     * @return \SMCstylus\Blog\Api\Data\Config\SidebarInterface|null
     */
    public function getSidebar();

    /**
     * @param \SMCstylus\Blog\Api\Data\Config\SidebarInterface|null $value
     * @return $this
     */
    public function setSidebar($value);

    /**
     * Meta title and description.
     *
     * @return \SMCstylus\Blog\Api\Data\Config\SeoInterface|null
     */
    public function getSeo();

    /**
     * @param \SMCstylus\Blog\Api\Data\Config\SeoInterface|null $value
     * @return $this
     */
    public function setSeo($value);
}
