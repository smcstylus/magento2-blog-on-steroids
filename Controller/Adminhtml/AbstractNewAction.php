<?php
/**
 * SMCstylus_Blog – Controller: shared base for the admin "new record" screens.
 *
 * Creating a record has no screen of its own: every entity's New action simply
 * hands the request to that entity's edit screen, which renders a blank form.
 * Six controllers carried their own copy of that one gesture; this base owns it
 * so each one is left with its constructor, and the two that need to prepare
 * something first override `execute` and call back up.
 *
 *  • ACL-protected admin operations - each action inherits or declares its
 *    ADMIN_RESOURCE
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Forward;
use Magento\Backend\Model\View\Result\ForwardFactory;

/**
 * Class AbstractNewAction
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class AbstractNewAction extends Action
{
    /**
     * Forward Factory
     *
     * @var ForwardFactory
     */
    public $resultForwardFactory;

    /**
     * AbstractNewAction constructor.
     *
     * @param Context $context
     * @param ForwardFactory $resultForwardFactory
     */
    public function __construct(
        Context $context,
        ForwardFactory $resultForwardFactory
    ) {
        parent::__construct($context);

        $this->resultForwardFactory = $resultForwardFactory;
    }

    /**
     * Hands the request to the edit screen, which renders the blank form.
     *
     * @return Forward
     */
    public function execute()
    {
        return $this->resultForwardFactory->create()->forward('edit');
    }
}
