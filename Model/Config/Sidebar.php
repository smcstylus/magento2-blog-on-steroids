<?php
/**
 * SMCstylus_Blog – the sidebar part of the blog configuration.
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

namespace SMCstylus\Blog\Model\Config;

use Magento\Framework\DataObject;
use SMCstylus\Blog\Api\Data\Config\SidebarInterface;

class Sidebar extends DataObject implements SidebarInterface
{
    public function getNumberRecent()
    {
        $value = $this->getData('number_recent');

        return $value === null || $value === '' ? null : (int)$value;
    }

    public function setNumberRecent($value)
    {
        return $this->setData('number_recent', $value);
    }

    public function getNumberMostView()
    {
        $value = $this->getData('number_most_view');

        return $value === null || $value === '' ? null : (int)$value;
    }

    public function setNumberMostView($value)
    {
        return $this->setData('number_most_view', $value);
    }
}
