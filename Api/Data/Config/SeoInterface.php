<?php
/**
 * SMCstylus_Blog – the search-engine part of the blog configuration.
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

interface SeoInterface
{
    /**
     * The blog's meta title.
     *
     * @return string|null
     */
    public function getMetaTitle();

    /**
     * @param string|null $value
     * @return $this
     */
    public function setMetaTitle($value);

    /**
     * The blog's meta description.
     *
     * @return string|null
     */
    public function getMetaDescription();

    /**
     * @param string|null $value
     * @return $this
     */
    public function setMetaDescription($value);
}
