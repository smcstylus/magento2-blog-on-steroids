<?php
/**
 * SMCstylus_Blog – API Interface: API interface for TopicSearchResultInterface.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Api\Data\SearchResult;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * Interface TopicSearchResultInterface
 * @package SMCstylus\Blog\Api\Data\SearchResult
 */
interface TopicSearchResultInterface extends SearchResultsInterface
{
    /**
     * @return \SMCstylus\Blog\Api\Data\TopicInterface[]
     */
    public function getItems();

    /**
     * @param \SMCstylus\Blog\Api\Data\TopicInterface[] $items
     * @return $this
     */
    public function setItems(?array $items = null);
}
