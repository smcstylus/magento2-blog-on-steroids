<?php
/**
 * SMCstylus_Blog – Controller: shared base for admin grid mass actions.
 *
 * Every mass action in this module repeats the same three steps: resolve the
 * grid selection, change each selected record while reporting the ones that
 * refuse, then return to the grid. This base owns those steps so each concrete
 * action is left with only the change it makes and the words it uses.
 *
 * The collection factory is deliberately typed loosely here: each entity has
 * its own generated factory with no shared interface, so a concrete action
 * narrows the type in its own constructor signature, which is the one the
 * ObjectManager reads. That keeps every action wired by convention with no
 * di.xml entries.
 *
 *  • ACL-protected admin operations - each action declares its ADMIN_RESOURCE
 *  • Grid selection is resolved through Magento's mass-action Filter
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Class AbstractMassAction
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class AbstractMassAction extends Action
{
    /**
     * Mass Action Filter
     *
     * @var Filter
     */
    protected Filter $filter;

    /**
     * The entity's generated collection factory, narrowed by each subclass.
     *
     * @var object
     */
    protected object $collectionFactory;

    /**
     * AbstractMassAction constructor.
     *
     * @param Context $context
     * @param Filter $filter
     * @param mixed $collectionFactory the entity's generated collection factory
     */
    public function __construct(
        Context $context,
        Filter $filter,
        $collectionFactory
    ) {
        parent::__construct($context);

        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * The records the administrator ticked in the grid, honouring select-all.
     *
     * Left to throw: an unresolvable selection is a broken request and belongs
     * on Magento's error page rather than behind a success redirect.
     *
     * @return AbstractDb
     * @throws LocalizedException
     */
    protected function selectedRecords(): AbstractDb
    {
        return $this->filter->getCollection($this->collectionFactory->create());
    }

    /**
     * Applies $change to every selected record and counts the ones that took.
     *
     * One stubborn record reports itself and the run continues, so a single bad
     * row cannot abandon the rest of a bulk operation half-done.
     *
     * @param AbstractDb $collection
     * @param callable $change
     *
     * @return int
     */
    protected function updateEach(AbstractDb $collection, callable $change): int
    {
        $updated = 0;

        foreach ($collection as $record) {
            try {
                $change($record);
                $updated++;
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (Exception $e) {
                $this->reportRecordFailure($record, $e);
            }
        }

        return $updated;
    }

    /**
     * How a single failed record is reported; overridden where an action words
     * it differently.
     *
     * @param mixed $record
     * @param Exception $e
     *
     * @return void
     */
    protected function reportRecordFailure($record, Exception $e): void
    {
        $this->_getSession()->addException(
            $e,
            __('Something went wrong while updating status for %1.', $record->getName())
        );
    }

    /**
     * Back to the grid the action was started from.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    protected function backToGrid()
    {
        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
    }
}
