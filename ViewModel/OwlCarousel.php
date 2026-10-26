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

namespace SMCstylus\Blog\ViewModel;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Which copy of Owl Carousel the blog's carousels load.
 *
 * The blog ships its own (through SMCstylus_MainCore, as `owlCarousel`). A
 * theme that already loads Owl Carousel - Porto does, as
 * `owl.carousel/owl.carousel.min` - can lend its copy instead, so the page
 * does not fetch the same library twice. Only the script changes: the blog's
 * carousel styles load either way.
 */
class OwlCarousel implements ArgumentInterface
{
    public const XML_USE_THEME = 'smcblog/display/use_theme_owl_carousel';
    public const XML_THEME_MODULE = 'smcblog/display/theme_owl_carousel_module';
    public const OWN_MODULE = 'owlCarousel';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * The RequireJS name to load. A name that does not look like one - a
     * typing slip in the setting - falls back to the blog's own copy rather
     * than breaking the carousels.
     */
    public function getModuleName(): string
    {
        if (!$this->scopeConfig->isSetFlag(self::XML_USE_THEME, ScopeInterface::SCOPE_STORE)) {
            return self::OWN_MODULE;
        }

        $name = trim((string)$this->scopeConfig->getValue(self::XML_THEME_MODULE, ScopeInterface::SCOPE_STORE));

        return preg_match('#^[A-Za-z0-9_][A-Za-z0-9_./-]*$#', $name) ? $name : self::OWN_MODULE;
    }

    /**
     * The name as a JavaScript string, for a template's `require([...])`.
     */
    public function getModuleNameJson(): string
    {
        return (string)json_encode($this->getModuleName(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
