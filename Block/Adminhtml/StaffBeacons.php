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

namespace SMCstylus\Blog\Block\Adminhtml;

use Magento\Framework\View\Element\Context;
use Magento\Framework\View\Element\Text;
use SMCstylus\Blog\Model\StaffMark;

/**
 * Hidden signed images, once per admin session, that mark this browser on the
 * storefronts living on other domains than the admin's.
 */
class StaffBeacons extends Text
{
    public function __construct(Context $context, private readonly StaffMark $staffMark, array $data = [])
    {
        parent::__construct($context, $data);
    }

    protected function _toHtml()
    {
        $html = '';
        foreach ($this->staffMark->takeBeacons() as $url) {
            $html .= '<img src="' . $this->escapeUrl($url) . '" alt="" width="1" height="1" style="position:absolute;left:-9999px" referrerpolicy="no-referrer">';
        }

        return $html;
    }
}
