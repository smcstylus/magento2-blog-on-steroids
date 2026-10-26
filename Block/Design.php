<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Design.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block;

use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Framework\View\Design\ThemeInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\Blog\Helper\Data as HelperData;

/**
 * Class Frontend
 *
 * @package SMCstylus\Blog\Block
 */
class Design extends Template
{
    /**
     * @var HelperData
     */
    public $helperData;

    /**
     * @var ThemeProviderInterface
     */
    protected $_themeProvider;

    /**
     * Design constructor.
     *
     * @param Context $context
     * @param HelperData $helperData
     * @param ThemeProviderInterface $_themeProvider
     * @param array $data
     */
    public function __construct(
        Context $context,
        HelperData $helperData,
        ThemeProviderInterface $_themeProvider,
        array $data = []
    ) {
        $this->helperData = $helperData;
        $this->_themeProvider = $_themeProvider;

        parent::__construct($context, $data);
    }

    /**
     * @return HelperData
     */
    public function getHelper()
    {
        return $this->helperData;
    }

    /**
     * @return string
     */
    public function getCustomCss(): string
    {
        return $this->helperData->getCustomCss();
    }

    /**
     * @return string
     */
    public function getCustomJs(): string
    {
        return $this->helperData->getCustomJs();
    }

    /**
     * Get Current Theme Name Function
     * @return string
     */
    public function getCurrentTheme()
    {
        // A theme id that names nothing answers no theme rather than a fatal
        // `getCode()` on null.
        $theme = $this->_themeProvider->getThemeById(
            $this->helperData->getConfigValue(DesignInterface::XML_PATH_THEME_ID)
        );

        return $theme ? (string)$theme->getCode() : '';
    }
}
