<?php
/**
 * SMCstylus_Blog – Block: history renderer for comma-separated term ids.
 *
 * Categories, tags and topics are all stored on a revision the same way - a
 * comma-separated list of ids - and were all rendered by the same twelve
 * lines. A subclass only has to say which kind of record its ids point at.
 *
 * The comma handling is kept exactly as it was: a term that no longer resolves
 * leaves an empty slot in the middle of the list, and only leading and
 * trailing separators are trimmed away.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History;

use Magento\Framework\DataObject;

/**
 * Class AbstractHistoryTermsRenderer
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History
 */
abstract class AbstractHistoryTermsRenderer extends AbstractHistoryRenderer
{
    /**
     * The kind of record the stored ids point at, as the blog helper names it.
     *
     * @return string
     */
    abstract protected function termType(): string;

    /**
     * @param DataObject $row
     *
     * @return string
     */
    public function render(DataObject $row)
    {
        $ids = $this->columnValue($row);

        if (!empty($ids)) {
            $names = [];
            foreach (explode(',', (string)$ids) as $termId) {
                $names[] = $this->loadRecord($this->termType(), $termId)->getName();
            }

            $this->replaceColumnValue($row, trim(implode(',', $names), ','));
        }

        return parent::render($row);
    }
}
