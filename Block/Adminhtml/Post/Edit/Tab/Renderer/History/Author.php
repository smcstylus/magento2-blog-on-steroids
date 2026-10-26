<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Author.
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
 * Class Author
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History
 */
class Author extends AbstractHistoryRenderer
{
    /**
     * A revision stores who made it as a single user id.
     *
     * @param DataObject $row
     *
     * @return string
     */
    public function render(DataObject $row)
    {
        $userId = $this->columnValue($row);

        if (!empty($userId)) {
            $this->replaceColumnValue($row, $this->loadRecord('author', $userId)->getName());
        }

        return parent::render($row);
    }
}
