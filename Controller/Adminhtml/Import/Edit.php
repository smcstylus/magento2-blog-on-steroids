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

namespace SMCstylus\Blog\Controller\Adminhtml\Import;

use Magento\Backend\App\Action;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\BuildsAdminPage;

/**
 * Class Edit
 * @package SMCstylus\Blog\Controller\Adminhtml\Import
 */
class Edit extends Action
{
    /**
     * Without it, any admin user could reach this, blog rights or not.
     */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::import';

    use BuildsAdminPage;

    /**
     * @var Registry
     */
    public $registry;

    /**
     * Edit constructor.
     *
     * @param Action\Context $context
     * @param PageFactory $resultPageFactory
     * @param Registry $registry
     */
    public function __construct(
        Action\Context $context,
        PageFactory $resultPageFactory,
        Registry $registry
    ) {
        parent::__construct($context);

        $this->registry = $registry;
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * The import settings form. It used to copy the last run's connection
     * details - password included - from the session into the registry, where
     * nothing read them.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        return $this->adminPage('SMCstylus_Blog::import', __('Import'), 'Import Settings');
    }
}
