<?php
/**
 * SMCstylus_Blog – the general part of the blog configuration.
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
use SMCstylus\Blog\Api\Data\Config\GeneralInterface;

class General extends DataObject implements GeneralInterface
{
    public function getBlogName()
    {
        $value = $this->getData('blog_name');

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setBlogName($value)
    {
        return $this->setData('blog_name', $value);
    }

    public function getIsLinkInMenu()
    {
        $value = $this->getData('is_link_in_menu');

        return $value === null || $value === '' ? null : (bool)$value;
    }

    public function setIsLinkInMenu($value)
    {
        return $this->setData('is_link_in_menu', $value);
    }

    public function getIsDisplayAuthor()
    {
        $value = $this->getData('is_display_author');

        return $value === null || $value === '' ? null : (bool)$value;
    }

    public function setIsDisplayAuthor($value)
    {
        return $this->setData('is_display_author', $value);
    }

    public function getBlogMode()
    {
        $value = $this->getData('blog_mode');

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setBlogMode($value)
    {
        return $this->setData('blog_mode', $value);
    }

    public function getBlogColor()
    {
        $value = $this->getData('blog_color');

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setBlogColor($value)
    {
        return $this->setData('blog_color', $value);
    }
}
