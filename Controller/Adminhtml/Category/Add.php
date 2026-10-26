<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Add.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Category;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Forward;
use Magento\Backend\Model\View\Result\ForwardFactory;
use SMCstylus\Blog\Controller\Adminhtml\AbstractNewAction;

/**
 * Class Add
 * @package SMCstylus\Blog\Controller\Adminhtml\Category
 */
class Add extends AbstractNewAction
{
    /**
     * Without it, any admin user could reach this, blog rights or not.
     */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';

    /**
     * Add constructor.
     *
     * @param Context $context
     * @param ForwardFactory $resultForwardFactory
     */
    public function __construct(
        Context $context,
        ForwardFactory $resultForwardFactory
    ) {
        parent::__construct($context, $resultForwardFactory);
    }

    /**
     * A blank category form should not reopen the tab that was last active on
     * some other category, so the remembered tab is dropped first.
     *
     * @return Forward
     */
    public function execute()
    {
        $this->_getSession()->unsSMCstylusBlogCategoryActiveTabId();

        return parent::execute();
    }
}
