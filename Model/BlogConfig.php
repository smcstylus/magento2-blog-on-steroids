<?php
/**
 * SMCstylus_Blog – the blog configuration, as the /config route answers it.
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
use SMCstylus\Blog\Api\Data\BlogConfigInterface;

class BlogConfig extends DataObject implements BlogConfigInterface
{
    public function getGeneral()
    {
        return $this->getData('general');
    }

    public function setGeneral($value)
    {
        return $this->setData('general', $value);
    }

    public function getSidebar()
    {
        return $this->getData('sidebar');
    }

    public function setSidebar($value)
    {
        return $this->setData('sidebar', $value);
    }

    public function getSeo()
    {
        return $this->getData('seo');
    }

    public function setSeo($value)
    {
        return $this->setData('seo', $value);
    }
}
