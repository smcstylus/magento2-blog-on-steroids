<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing CustomerGrid.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Author;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\View\LayoutFactory;

/**
 * Class CustomerGrid
 * @package SMCstylus\Blog\Controller\Adminhtml\Author
 */
class CustomerGrid extends Action
{
    /**
     * Without it, any admin user could reach this, blog rights or not.
     */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::author';

    /**
     * @var RawFactory
     */
    protected $resultRawFactory;

    /**
     * @var LayoutFactory
     */
    protected $layoutFactory;

    /**
     * @param Context $context
     * @param RawFactory $resultRawFactory
     * @param LayoutFactory $layoutFactory
     */
    public function __construct(
        Context $context,
        RawFactory $resultRawFactory,
        LayoutFactory $layoutFactory
    ) {
        parent::__construct($context);

        $this->resultRawFactory = $resultRawFactory;
        $this->layoutFactory = $layoutFactory;
    }

    /**
     * Grid Action
     *
     * @return Raw
     */
    public function execute()
    {
        $grid = $this->layoutFactory->create()
            ->createBlock(\SMCstylus\Blog\Block\Adminhtml\Author\CustomerGrid::class, 'blog.customer.grid');

        return $this->resultRawFactory->create()->setContents($grid->toHtml());
    }
}
