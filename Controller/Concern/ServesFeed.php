<?php
/**
 * SMCstylus_Blog – serving one of the blog's RSS feeds.
 *
 * The posts feed and the category feed each held a copy of Magento's own
 * `Rss\Controller\Feed\Index::execute()`, with two things left out of it.
 *
 * Magento's checks the global `rss/config/active` switch. Leaving that out
 * is deliberate and stays: the blog has its own Show RSS setting, and a
 * store that keeps the catalog feeds off may still want the blog's.
 *
 * It also asks the provider `isAllowed()` before serving anything. That was
 * left out too, and should not have been: it is the provider's own gate, and
 * skipping it served a feed whatever the provider said.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Concern;

use InvalidArgumentException;
use Magento\Framework\Exception\NotFoundException;

trait ServesFeed
{
    /**
     * @throws NotFoundException
     */
    private function serveFeed(string $type): void
    {
        try {
            $provider = $this->rssManager->getProvider($type);
        } catch (InvalidArgumentException $unknown) {
            throw new NotFoundException(__($unknown->getMessage()));
        }

        if ($provider->isAuthRequired() && !$this->auth()) {
            return;
        }

        if (!$provider->isAllowed()) {
            throw new NotFoundException(__('Page not found.'));
        }

        $rss = $this->rssFactory->create();
        $rss->setDataProvider($provider);

        $this->getResponse()
            ->setHeader('Content-type', 'text/xml; charset=UTF-8')
            ->setBody($rss->createRssXml());
    }
}
