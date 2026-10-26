<?php
/**
 * SMCstylus_Blog – Controller: Frontend controller for Rss.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Category;

use InvalidArgumentException;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Exception\RuntimeException;
use Magento\Rss\Controller\Feed;

/**
 * Class Rss
 * @package SMCstylus\Blog\Controller\Category
 */
class Rss extends Feed
{
    use \SMCstylus\Blog\Controller\Concern\ServesFeed;

    /**
     * @return ResponseInterface|ResultInterface|void
     * @throws NotFoundException
     * @throws InputException
     * @throws RuntimeException
     */
    public function execute()
    {
        // Without a category there is no feed to serve. This used to answer
        // 200 with an empty body.
        if (!(int)$this->getRequest()->getParam('category_id')) {
            throw new NotFoundException(__('Page not found.'));
        }

        $this->serveFeed('blog_categories');
    }
}
