<?php
/**
 * SMCstylus_Blog – Controller: an author's own profile page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Author;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Concern\ServesAuthorArea;
use SMCstylus\Blog\Helper\Data;

/**
 * An author's profile, as they edit it.
 */
class Information extends Action
{
    use ServesAuthorArea;

    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * @var Data
     */
    private $_helperBlog;

    /**
     * @var Registry
     */
    private $coreRegistry;

    public function __construct(Context $context, PageFactory $resultPageFactory, Data $helperData, Registry $coreRegistry)
    {
        $this->resultPageFactory = $resultPageFactory;
        $this->_helperBlog = $helperData;
        $this->coreRegistry = $coreRegistry;

        parent::__construct($context);
    }

    public function execute()
    {
        return $this->authorPage(static fn() => __('Author Information'));
    }
}
