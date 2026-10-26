<?php
/**
 * SMCstylus_Blog – About Page Controller.
 *
 * Displays the "About" page for the Blog module
 * inside the admin Content menu section.
 *
 * Responsibilities:
 *  • Render about.phtml inside admin content area
 *  • Log all access and unexpected errors
 *  • Set active admin menu entry for UI consistency
 *
 * Logging:
 *  • Uses per-module channel: smcstylus_blog.log
 *  • Based on SMCstylus MainCore LoggerManager
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\About;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\MainCore\Logger\ModuleLoggerTrait;

/**
 * Class Index
 * @package SMCstylus\Blog\Controller\Adminhtml\About
 */
class Index extends Action
{
    use ModuleLoggerTrait;

    /** Admin ACL permission required for this page */
    public const ADMIN_RESOURCE = 'SMCstylus_Blog::about';

    /**
     * @var PageFactory
     */
    private PageFactory $resultPageFactory;

    /**
     * @var LoggerManager
     */
    private LoggerManager $loggerManager;

    /**
     * Constructor
     *
     * @param PageFactory $resultPageFactory
     * @param LoggerManager $loggerManager
     * @param Context $context
     */
    public function __construct(
        PageFactory $resultPageFactory,
        LoggerManager $loggerManager,
        Context $context
    ) {
        parent::__construct($context);

        $this->resultPageFactory = $resultPageFactory;
        $this->loggerManager     = $loggerManager;
    }

    /**
     * Execute
     *
     * @return Page
     */
    public function execute()
    {
        $logger = $this->loggerManager->getForModule('SMCstylus_Blog');

        try {
            // Log successful page access
            $logger->info('[Blog] About page opened', [
                'module'  => 'SMCstylus_Blog',
                'context' => 'Admin access'
            ]);

            /** @var Page $page */
            $page = $this->resultPageFactory->create();

            // Highlight correct menu entry
            $page->setActiveMenu('SMCstylus_Blog::about');

            // Set page title
            $page->getConfig()->getTitle()->prepend(__('SMCstylus Blog on Steroids | About'));

            return $page;

        } catch (\Throwable $e) {
            // Log any rendering errors
            $logger->error('[Blog] About page error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }
}
