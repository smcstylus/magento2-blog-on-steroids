<?php
/**
 * SMCstylus_Blog – a category, as the web API reads and writes it.
 *
 * A term with a place in a tree. `path` is the chain of ids from the root
 * ("1/2/38"), `level` its depth, and `children_count` how many categories hang
 * anywhere below it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api\Data;

interface CategoryInterface extends TermInterface
{
    /**
     * The category it sits under.
     *
     * @return int|null
     */
    public function getParentId();

    /**
     * @param int|null $parentId
     * @return $this
     */
    public function setParentId($parentId);

    /**
     * The ids from the root down to this one, joined by "/".
     *
     * @return string|null
     */
    public function getPath();

    /**
     * @param string|null $path
     * @return $this
     */
    public function setPath($path);

    /**
     * Its order among its siblings.
     *
     * @return int|null
     */
    public function getPosition();

    /**
     * @param int|null $position
     * @return $this
     */
    public function setPosition($position);

    /**
     * Its depth in the tree.
     *
     * @return int|null
     */
    public function getLevel();

    /**
     * @param int|null $level
     * @return $this
     */
    public function setLevel($level);

    /**
     * How many categories sit anywhere below it.
     *
     * @return int|null
     */
    public function getChildrenCount();

    /**
     * @param int|null $childrenCount
     * @return $this
     */
    public function setChildrenCount($childrenCount);
}
