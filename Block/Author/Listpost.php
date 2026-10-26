<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Listpost.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Author;

use SMCstylus\Blog\Helper\Data;

/**
 * Class Listpost
 * @package SMCstylus\Blog\Block\Author
 */
class Listpost extends \SMCstylus\Blog\Block\AbstractTermListpost
{

    /**
     * @return string
     */
    protected function getBlogType()
    {
        return Data::TYPE_AUTHOR;
    }

    /**
     * An author page says what it is rather than naming the author, which is
     * already the heading of the page.
     *
     * @param \Magento\Framework\DataObject $record
     *
     * @return \Magento\Framework\Phrase
     */
    protected function getBreadcrumbLabel($record)
    {
        return __('Author');
    }

    /**
     * An author carries no meta title of its own.
     *
     * @param \Magento\Framework\DataObject $record
     *
     * @return null
     */
    protected function getRecordMetaTitle($record)
    {
        return null;
    }

    /**
     * Kept because it is the name this block has always answered to.
     *
     * @return \Magento\Framework\DataObject|null
     */
    protected function getAuthor()
    {
        return $this->getBlogObject();
    }
}
