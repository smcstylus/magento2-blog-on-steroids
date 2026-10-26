<?php
/**
 * SMCstylus_Blog – Admin: the list of REST API keys.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Apikey;

use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Model\ApiKeyFactory;

/**
 * Class Index
 * @package SMCstylus\Blog\Controller\Adminhtml\Apikey
 */
class Index extends AbstractApikey
{
    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * @param Context $context
     * @param ApiKeyFactory $apiKeyFactory
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        ApiKeyFactory $apiKeyFactory,
        PageFactory $resultPageFactory
    ) {
        $this->resultPageFactory = $resultPageFactory;

        parent::__construct($context, $apiKeyFactory);
    }

    /**
     * @return Page
     */
    public function execute()
    {
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('SMCstylus_Blog::apikey');
        $page->getConfig()->getTitle()->prepend(__('SMCstylus Blog on Steroids | REST API Keys'));

        return $page;
    }
}
