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

namespace SMCstylus\Blog\Block\Category;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use SMCstylus\Blog\Helper\Data;

/**
 * Class Listpost
 * @package SMCstylus\Blog\Block\Category
 */
class Listpost extends \SMCstylus\Blog\Block\AbstractTermListpost
{

    /**
     * @return string
     */
    protected function getBlogType()
    {
        return Data::TYPE_CATEGORY;
    }
}
