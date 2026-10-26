<?php
/**
 * SMCstylus_Blog – Controller: Frontend controller for Router.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Magento\Framework\Url;
use SMCstylus\Blog\Helper\Data;

/**
 * Class Router
 * @package SMCstylus\Blog\Controller
 */
class Router implements RouterInterface
{
    const URL_SUFFIX_RSS_XML = '.xml';

    /**
     * @var ActionFactory
     */
    public $actionFactory;

    /**
     * @var Data
     */
    public $helper;

    /**
     * @var ProductCollectionFactory
     */
    private $productCollectionFactory;

    /**
     * @param ActionFactory $actionFactory
     * @param Data $helper
     */
    public function __construct(
        ActionFactory $actionFactory,
        Data $helper,
        ?ProductCollectionFactory $productCollectionFactory = null
    ) {
        $this->actionFactory = $actionFactory;
        $this->helper        = $helper;
        $this->productCollectionFactory = $productCollectionFactory
            ?? ObjectManager::getInstance()->get(ProductCollectionFactory::class);
    }

    /**
     * The product a /blog/product/<url-key> address names, in the current store.
     */
    private function productIdByUrlKey(string $urlKey): int
    {
        if ($urlKey === '') {
            return 0;
        }

        return (int)$this->productCollectionFactory->create()
            ->addStoreFilter()
            ->addAttributeToFilter('url_key', $urlKey)
            ->setPageSize(1)
            ->getFirstItem()
            ->getId();
    }

    /**
     * @param RequestInterface $request
     *
     * @return ActionInterface|null
     */
    public function match(RequestInterface $request)
    {
        if (!$this->helper->isEnabled()) {
            return null;
        }

        $rssAction  = "rss.xml";
        $identifier = trim($request->getPathInfo(), '/');
        $urlSuffix  = $this->helper->getUrlSuffix();

        if ($length = strlen($urlSuffix)) {
            if (substr($identifier, -$length) === $urlSuffix && !$this->isRss($identifier)) {
                $identifier = substr($identifier, 0, strlen($identifier) - $length);
            } elseif ($identifier !== $this->helper->getRoute()) {
                // The bare route prefix (/blog) is the index page and never
                // carries the suffix; nulling it here made the blog homepage
                // unroutable on any store with a url_suffix configured.
                $identifier = $this->checkRssIdentifier($identifier);
            }
        } elseif (strpos($identifier, $rssAction) !== false) {
            $identifier = $this->checkRssIdentifier($identifier);
        }

        $routePath = explode('/', (string)$identifier);
        $routeSize = count($routePath);
        if (!$routeSize || ($routeSize > 3) || (array_shift($routePath) !== $this->helper->getRoute())) {
            return null;
        }

        $request->setModuleName('smcstylus_blog')
            ->setAlias(Url::REWRITE_REQUEST_PATH_ALIAS, $identifier . $urlSuffix);
        $controller = array_shift($routePath);
        if (!$controller) {
            $request->setControllerName('post')
                ->setActionName('index')
                ->setPathInfo('/smcstylus_blog/post/index');

            return $this->actionFactory->create(Forward::class);
        }

        $action = array_shift($routePath) ?: 'index';

        [$controller, $request, $action] = $this->switchController($controller, $request, $action);

        $request->setControllerName($controller)
            ->setActionName($action)
            ->setPathInfo('/smcstylus_blog/' . $controller . '/' . $action);

        return $this->actionFactory->create(Forward::class);
    }

    /**
     * Turns the segments after the route into a controller, an action and a
     * record id.
     *
     * Every kind of record is reached the same way - find it by its url key,
     * pass the id on, show it - so the kinds are a table rather than a branch
     * each. Posts and categories also answer `index` and `rss` under their own
     * name, a month is a key rather than a record, and anything that is not a
     * kind is a post's url key: that is how `/blog/<post>` works.
     *
     * @param string $controller
     * @param RequestInterface $request
     * @param string $action
     * @return array
     */
    public function switchController($controller, $request, $action)
    {
        $kinds = [
            'post' => Data::TYPE_POST,
            'category' => Data::TYPE_CATEGORY,
            'tag' => Data::TYPE_TAG,
            'topic' => Data::TYPE_TOPIC,
            'author' => Data::TYPE_AUTHOR,
        ];

        // All the posts about one product: /blog/product/<the product's url key>.
        if ($controller === 'product') {
            $request->setParam('id', $this->productIdByUrlKey((string)$action));

            return [$controller, $request, 'view'];
        }

        if ($controller === 'month') {
            $request->setParam('month_key', $action);

            return [$controller, $request, 'view'];
        }

        if (!isset($kinds[$controller])) {
            [$controller, $action] = ['post', $controller];
        } elseif (in_array($controller, ['post', 'category'], true) && in_array($action, ['index', 'rss'], true)) {
            return [$controller, $request, $action];
        }

        $request->setParam('id', $this->helper->getObjectByParam($action, 'url_key', $kinds[$controller])->getId());

        return [$controller, $request, 'view'];
    }

    /**
     * Whether an address asks for a feed: its last segment is `rss`, with or
     * without an extension.
     *
     * @param string|null $identifier
     * @return bool
     */
    public function isRss($identifier)
    {
        $last = basename((string)$identifier);

        return explode('.', $last)[0] === 'rss';
    }

    /**
     * A feed address with its `.xml` taken off, or null when the address is
     * not a feed - which is what makes `match()` decline it.
     *
     * @param string|null $identifier
     * @return string|null
     */
    public function checkRssIdentifier($identifier)
    {
        $identifier = (string)$identifier;

        if (!$this->isRss($identifier) || !str_ends_with($identifier, self::URL_SUFFIX_RSS_XML)) {
            return null;
        }

        return substr($identifier, 0, -strlen(self::URL_SUFFIX_RSS_XML));
    }
}
