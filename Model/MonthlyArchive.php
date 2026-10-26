<?php
/**
 * SMCstylus_Blog – one month of the archive.
 *
 * A plain value carried by the /config or /monthly route. The setters accept
 * what configuration actually holds - strings, and nothing at all where a
 * setting was never saved - and the getters give the API the type it declares.
 * They used to demand bool, int and string outright, so the configuration
 * route answered a TypeError on every call.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model;

use Magento\Framework\DataObject;
use SMCstylus\Blog\Api\Data\MonthlyArchiveInterface;

class MonthlyArchive extends DataObject implements MonthlyArchiveInterface
{
    public function getLabel()
    {
        $value = $this->getData('label');

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setLabel($value)
    {
        return $this->setData('label', $value);
    }

    public function getPostCount()
    {
        $value = $this->getData('post_count');

        return $value === null || $value === '' ? null : (int)$value;
    }

    public function setPostCount($value)
    {
        return $this->setData('post_count', $value);
    }

    public function getLink()
    {
        $value = $this->getData('link');

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setLink($value)
    {
        return $this->setData('link', $value);
    }
}
