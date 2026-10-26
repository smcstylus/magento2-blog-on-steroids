<?php
/**
 * SMCstylus_Blog – Model: Data model for Pagination.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\ValidatorException;

/**
 * Class Pagination
 * @package SMCstylus\Blog\Model\Config\Backend
 */
class Pagination extends Value
{
    /**
     * @return Value
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        // `empty()` calls the string "0" no value at all, so a pagination of
        // zero skipped validation completely and was stored, leaving the post
        // lists asking for zero rows a page.
        // Surrounding whitespace is stored as-is otherwise, and a value of
        // "  " reads back as zero rows a page further down.
        $value = trim((string)$this->getValue());
        $this->setValue($value);

        if ($value !== '') {
            foreach (explode(',', $value) as $entry) {
                // The message promises a positive integer, so "1.5" has to be
                // refused too; is_numeric() was letting it through.
                $entry = trim($entry);

                if (!ctype_digit($entry) || (int)$entry < 1) {
                    throw new ValidatorException(__('Pagination value must be a positive integer.'));
                }
            }
        }

        // Value::beforeSave() is chainable and every other backend model in
        // Magento returns it; this one dropped it on the floor and answered
        // null.
        return parent::beforeSave();
    }
}
