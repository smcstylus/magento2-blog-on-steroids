<?php
/**
 * SMCstylus_Blog – the search-engine part of the blog configuration.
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
use SMCstylus\Blog\Api\Data\Config\SeoInterface;

class Seo extends DataObject implements SeoInterface
{
    public function getMetaTitle()
    {
        $value = $this->getData('meta_title');

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setMetaTitle($value)
    {
        return $this->setData('meta_title', $value);
    }

    public function getMetaDescription()
    {
        $value = $this->getData('meta_description');

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setMetaDescription($value)
    {
        return $this->setData('meta_description', $value);
    }
}
