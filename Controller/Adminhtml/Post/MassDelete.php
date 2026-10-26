<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing MassDelete.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Post\CollectionFactory;

/**
 * Class MassDelete
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class MassDelete extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /**
     * MassDelete constructor.
     *
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory
    ) {
        parent::__construct($context, $filter, $collectionFactory);
    }

    /**
     * Deletes the selected posts in one statement per row.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $posts = $this->selectedRecords();

        try {
            $posts->walk('delete');

            $this->messageManager->addSuccessMessage(__('Posts has been deleted.'));
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Something wrong when delete Posts.'));
        }

        return $this->backToGrid();
    }
}
