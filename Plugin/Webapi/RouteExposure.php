<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Plugin\Webapi;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Webapi\Controller\Rest\Router;
use Magento\Webapi\Controller\Rest\Router\Route;

/**
 * Hides every blog REST route (404) while the REST API is disabled in configuration.
 */
class RouteExposure
{
    private const CONFIG_PATH_API_ENABLED = 'smcblog/advanced/api_enabled';

    /**
     * @var ScopeConfigInterface
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Reject matched blog routes when the REST API is disabled
     *
     * @param Router $subject
     * @param Route $route
     * @return Route
     * @throws WebapiException
     */
    public function afterMatch(Router $subject, Route $route): Route
    {
        if (!$this->scopeConfig->isSetFlag(self::CONFIG_PATH_API_ENABLED)
            && str_starts_with($route->getServiceClass(), 'SMCstylus\\Blog\\')
        ) {
            throw new WebapiException(__('Request does not match any route.'), 0, WebapiException::HTTP_NOT_FOUND);
        }

        return $route;
    }
}
