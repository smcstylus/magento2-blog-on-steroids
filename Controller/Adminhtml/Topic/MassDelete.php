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

namespace SMCstylus\Blog\Controller\Adminhtml\Topic;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use SMCstylus\Blog\Controller\Adminhtml\AbstractMassAction;
use SMCstylus\Blog\Model\ResourceModel\Topic\CollectionFactory;

/**
 * Class MassDelete
 * @package SMCstylus\Blog\Controller\Adminhtml\Topic
 */
class MassDelete extends AbstractMassAction
{
    const ADMIN_RESOURCE = 'SMCstylus_Blog::topic';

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
     * Deletes the selected topics.
     *
     * @return ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $topics = $this->selectedRecords();

        try {
            $topics->walk('delete');

            $this->messageManager->addSuccessMessage(__('Topics has been deleted.'));
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage(__('Something wrong when delete Topics.'));
        }

        return $this->backToGrid();
    }
}
