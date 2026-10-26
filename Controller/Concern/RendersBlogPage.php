<?php
/**
 * SMCstylus_Blog – how a storefront blog page is answered.
 *
 * The tag, topic, category, author, month and list pages each repeated the
 * same few lines, and the copies had drifted apart in ways that showed:
 *
 *  - a missing or switched-off record answered with `_redirect('noroute')`,
 *    which is a 302 to `/noroute` - so `/blog/tag/gone` told a search engine
 *    it had moved, not that it was not there. It is a 404 at its own address
 *    now, the way Magento's own catalog answers;
 *  - the topic page never asked whether the topic belongs to the store being
 *    browsed, which the tag and category pages did, so a topic kept to one
 *    store view was readable on every other.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Concern;

use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Model\AbstractModel;
use SMCstylus\Blog\Helper\Data as HelperBlog;

trait RendersBlogPage
{
    /**
     * A blog page in the layout the blog is configured to use.
     */
    private function blogPage(HelperBlog $helper): ResultInterface
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->setPageLayout($helper->getSidebarLayout());

        return $page;
    }

    /**
     * The record's page, or a 404 if it does not exist, is switched off, or
     * belongs to a different store view than the one being browsed.
     */
    private function pageFor(AbstractModel $record, HelperBlog $helper): ResultInterface
    {
        if (!$record->getId() || !$record->getEnabled() || !$helper->checkStore($record)) {
            return $this->notFound();
        }

        return $this->blogPage($helper);
    }

    /**
     * A 404 answered at the address that was asked for.
     */
    private function notFound(): ResultInterface
    {
        return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
    }
}
