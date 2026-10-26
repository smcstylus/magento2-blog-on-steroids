<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing History.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\PostHistoryFactory;

/**
 * Class History
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class History extends AbstractEntityAction
{
    /** Authorization level of a basic admin session */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /**
     * @var PostHistoryFactory
     */
    public $postHistoryFactory;

    /**
     * @var PostFactory
     */
    protected $postFactory;

    /**
     * @var DateTime
     */
    protected $date;

    /**
     * History constructor.
     *
     * @param PostHistoryFactory $postHistoryFactory
     * @param PostFactory $postFactory
     * @param Registry $coreRegistry
     * @param DateTime $date
     * @param Context $context
     */
    public function __construct(
        PostHistoryFactory $postHistoryFactory,
        PostFactory $postFactory,
        Registry $coreRegistry,
        DateTime $date,
        Context $context
    ) {
        parent::__construct($context, $coreRegistry);

        $this->postHistoryFactory = $postHistoryFactory;
        $this->postFactory = $postFactory;
        $this->date = $date;
    }

    /**
     * @param bool $register
     *
     * @return bool|\SMCstylus\Blog\Model\PostHistory
     */
    protected function initPostHistory($register = false)
    {
        return $this->loadEntity(
            $this->postHistoryFactory,
            (int)$this->getRequest()->getParam('id'),
            'smcstylus_blog_post_history',
            __('This History no longer exists.'),
            (bool)$register
        );
    }
}
