<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Topic.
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
use SMCstylus\Blog\Model\TopicFactory;

/**
 * Class Topic
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class Topic extends AbstractEntityAction
{
    /** Authorization level of a basic admin session */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::topic';

    /**
     * Topic Factory
     *
     * @var TopicFactory
     */
    public $topicFactory;

    /**
     * Topic constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param TopicFactory $topicFactory
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        TopicFactory $topicFactory
    ) {
        parent::__construct($context, $coreRegistry);

        $this->topicFactory = $topicFactory;
    }

    /**
     * @param bool $register
     *
     * @return bool|\SMCstylus\Blog\Model\Topic
     */
    protected function initTopic($register = false)
    {
        return $this->loadEntity(
            $this->topicFactory,
            (int)$this->getRequest()->getParam('id'),
            'smcstylus_blog_topic',
            __('This topic no longer exists.'),
            (bool)$register
        );
    }
}
