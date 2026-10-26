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

namespace SMCstylus\Blog\Block\Sidebar;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\Blog\Helper\Data;

class Compare extends Template
{
    protected $helperData;

    public function __construct(
        Context $context,
        Data $helperData,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->helperData = $helperData;
    }

    public function isEnabled()
    {
        return (bool)$this->helperData->getBlogConfig('sidebar/compare_sidebar/enable_compare');
    }

    public function getTitle()
    {
        return $this->helperData->getBlogConfig('sidebar/compare_sidebar/title_compare') ?: __('Compare Products');
    }

    public function getEmptyText()
    {
        return $this->helperData->getBlogConfig('sidebar/compare_sidebar/empty_text_compare') ?: __('No items to compare');
    }

    public function getButtonText()
    {
        return $this->helperData->getBlogConfig('sidebar/compare_sidebar/button_text_compare') ?: __('View Compare');
    }
}
