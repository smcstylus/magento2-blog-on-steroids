<?php
/**
 * SMCstylus_Blog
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

class VisibleRows extends Value
{
    public function beforeSave()
    {
        $value = filter_var($this->getValue(), FILTER_VALIDATE_INT);
        if ($value === false || $value < 5 || $value > 50) {
            throw new ValidatorException(__('Visible rows must be an integer between 5 and 50.'));
        }

        $this->setValue((string)$value);

        return parent::beforeSave();
    }
}
