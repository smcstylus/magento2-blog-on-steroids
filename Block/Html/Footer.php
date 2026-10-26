<?php
/**
 * SMCstylus_Blog – Block: the "Blog" link in the store footer.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Html;

use Magento\Framework\View\Element\Html\Link;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\Blog\Helper\Data;

/**
 * Its template decides whether to show it, from the blog's settings.
 */
class Footer extends Link
{
    /**
     * The default template's path was written with a backslash, which no
     * filesystem but Windows resolves; the layouts always named their own.
     *
     * @var string
     */
    protected $_template = 'SMCstylus_Blog::html/footer.phtml';

    /**
     * @var Data
     */
    private $helper;

    public function __construct(Context $context, Data $helper, array $data = [])
    {
        $this->helper = $helper;
        parent::__construct($context, $data);
    }

    public function getHref()
    {
        return $this->helper->getBlogUrl('');
    }

    public function getLabel()
    {
        return $this->helper->getBlogName();
    }

    public function getHelperData()
    {
        return $this->helper;
    }
}
