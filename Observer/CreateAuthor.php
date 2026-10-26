<?php
/**
 * SMCstylus_Blog – Observer: an author request made while registering.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Observer;

use Exception;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\AuthorFactory;

/**
 * The customer registration form carries an "I want to write for the blog"
 * box while the settings let customers ask. Ticked, the new account comes
 * with an author request - approved straight away if the settings say so.
 *
 * The box is only shown under that setting, but the request was honoured
 * without it: a registration posting `is_smcstylus_author` made an author
 * whatever the setting said.
 */
class CreateAuthor implements ObserverInterface
{
    /**
     * @var Data
     */
    private $helper;

    /**
     * @var AuthorFactory
     */
    private $authorFactory;

    /**
     * @var ManagerInterface
     */
    private $messageManager;

    public function __construct(Data $helper, AuthorFactory $authorFactory, ManagerInterface $manager)
    {
        $this->helper = $helper;
        $this->authorFactory = $authorFactory;
        $this->messageManager = $manager;
    }

    public function execute(Observer $observer)
    {
        $asked = $observer->getData('account_controller')->getRequest()->getParam('is_smcstylus_author');

        if (!$asked || !$this->helper->isEnabled() || !$this->helper->getConfigGeneral('customer_approve')) {
            return;
        }

        $customer = $observer->getData('customer');

        try {
            $this->authorFactory->create()->addData([
                'customer_id' => $customer->getId(),
                'name' => $customer->getFirstname(),
                'type' => '1',
                'status' => $this->helper->getConfigGeneral('auto_approve') ? 1 : 0,
            ])->save();
        } catch (Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the Author.'));
        }
    }
}
