<?php
/**
 * SMCstylus_Blog – the general part of the blog configuration.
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

interface GeneralInterface
{
    /**
     * The blog's name.
     *
     * @return string|null
     */
    public function getBlogName();

    /**
     * @param string|null $value
     * @return $this
     */
    public function setBlogName($value);

    /**
     * Whether the blog is linked from the top menu.
     *
     * @return bool|null
     */
    public function getIsLinkInMenu();

    /**
     * @param bool|null $value
     * @return $this
     */
    public function setIsLinkInMenu($value);

    /**
     * Whether posts show their author.
     *
     * @return bool|null
     */
    public function getIsDisplayAuthor();

    /**
     * @param bool|null $value
     * @return $this
     */
    public function setIsDisplayAuthor($value);

    /**
     * How lists are laid out.
     *
     * @return string|null
     */
    public function getBlogMode();

    /**
     * @param string|null $value
     * @return $this
     */
    public function setBlogMode($value);

    /**
     * The accent colour.
     *
     * @return string|null
     */
    public function getBlogColor();

    /**
     * @param string|null $value
     * @return $this
     */
    public function setBlogColor($value);
}
