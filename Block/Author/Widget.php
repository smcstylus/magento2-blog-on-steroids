<?php
/**
 * SMCstylus_Blog – Block: the author box on an author's page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Author;

use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Helper\Data;

class Widget extends Frontend
{
    /**
     * The author whose page this is: the router puts their id in the request
     * once the url key has matched one.
     *
     * @return \SMCstylus\Blog\Model\Author|null
     */
    public function getCurrentAuthor()
    {
        $id = (int)$this->getRequest()->getParam('id');
        $author = $id ? $this->helperData->getObjectByParam($id, null, Data::TYPE_AUTHOR) : null;

        return $author && $author->getId() ? $author : null;
    }
}
