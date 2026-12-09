<?php
/**
 * SMCstylus_Blog – API Interface: API interface for TagSearchResultInterface.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api\Data\SearchResult;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Interface TagSearchResultInterface
 * @package SMCstylus\Blog\Api\Data\SearchResult
 */
interface TagSearchResultInterface extends SearchResultsInterface
{
    /**
     * @return \SMCstylus\Blog\Api\Data\TagInterface[]
     */
    public function getItems();

    /**
     * @param \SMCstylus\Blog\Api\Data\TagInterface[] $items
     * @return $this
     */
    public function setItems(?array $items = null);
}
