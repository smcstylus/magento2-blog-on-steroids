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

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;

class ImportForm extends Action
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';

    protected $pageFactory;

    public function __construct(Context $context, PageFactory $pageFactory)
    {
        $this->pageFactory = $pageFactory;
        parent::__construct($context);
    }

    public function execute()
    {
        // Debug: show URL being generated
        file_put_contents('/tmp/importform_debug.txt', date('Y-m-d H:i:s') . " - ImportForm called\n", FILE_APPEND);

        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->prepend(__('Import Categories'));
        return $page;
    }
}
