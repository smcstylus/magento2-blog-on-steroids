<?php
/**
 * SMCstylus_Blog – one month of the archive.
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

interface MonthlyArchiveInterface
{
    /**
     * The month as it is shown.
     *
     * @return string|null
     */
    public function getLabel();

    /**
     * @param string|null $value
     * @return $this
     */
    public function setLabel($value);

    /**
     * How many posts it holds.
     *
     * @return int|null
     */
    public function getPostCount();

    /**
     * @param int|null $value
     * @return $this
     */
    public function setPostCount($value);

    /**
     * The address of its page.
     *
     * @return string|null
     */
    public function getLink();

    /**
     * @param string|null $value
     * @return $this
     */
    public function setLink($value);
}
