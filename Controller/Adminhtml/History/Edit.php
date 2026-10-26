<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Edit.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\History;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\BuildsAdminPage;
use SMCstylus\Blog\Controller\Adminhtml\History;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\PostHistoryFactory;

/**
 * Class Edit
 * @package SMCstylus\Blog\Controller\Adminhtml\History
 */
class Edit extends History
{
    use BuildsAdminPage;

    /**
     * Edit constructor.
     *
     * @param PostHistoryFactory $postHistoryFactory
     * @param PostFactory $postFactory
     * @param Registry $coreRegistry
     * @param DateTime $date
     * @param PageFactory $resultPageFactory
     * @param Context $context
     */
    public function __construct(
        PostHistoryFactory $postHistoryFactory,
        PostFactory $postFactory,
        Registry $coreRegistry,
        DateTime $date,
        PageFactory $resultPageFactory,
        Context $context
    ) {
        parent::__construct($postHistoryFactory, $postFactory, $coreRegistry, $date, $context);

        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * A revision is shown through the post form, so it registers itself under
     * the post key the form blocks read.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $history = $this->initPostHistory();
        if (!$history) {
            return $this->missingRecordRedirect();
        }

        $this->coreRegistry->register('smcstylus_blog_post', $history);

        return $this->adminPage(
            'SMCstylus_Blog::history',
            __('Post History'),
            __('Edit Post History')
        );
    }
}
