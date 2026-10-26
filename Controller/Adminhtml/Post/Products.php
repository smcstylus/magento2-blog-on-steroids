<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Products.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\LayoutFactory;
use SMCstylus\Blog\Controller\Adminhtml\Post;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\PostHistoryFactory;

/**
 * Class Products
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class Products extends Post
{
    /**
     * @var LayoutFactory
     */
    protected $resultLayoutFactory;

    /**
     * @var PostHistoryFactory
     */
    protected $postHistoryFactory;

    /**
     * Products constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param PostFactory $productFactory
     * @param PostHistoryFactory $postHistoryFactory
     * @param LayoutFactory $resultLayoutFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        PostFactory $productFactory,
        PostHistoryFactory $postHistoryFactory,
        LayoutFactory $resultLayoutFactory
    ) {
        parent::__construct($productFactory, $registry, $context);

        $this->resultLayoutFactory = $resultLayoutFactory;
        $this->postHistoryFactory = $postHistoryFactory;
    }

    /**
     * Save action
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $request = $this->getRequest();

        // A revision's tab lists the products that revision was saved with. A
        // post deleted meanwhile gets an empty grid; the grid used to call
        // getId() on nothing.
        $record = $request->getParam('history')
            ? $this->postHistoryFactory->create()->load((int)$request->getParam('id'))
            : ($this->initPost() ?: $this->postFactory->create());
        $this->coreRegistry->register('smcstylus_blog_post', $record);

        return $this->resultLayoutFactory->create();
    }
}
