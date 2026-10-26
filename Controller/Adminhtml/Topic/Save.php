<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Save.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Topic;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Helper\Js;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\LayoutFactory;
use SMCstylus\Blog\Controller\Adminhtml\Topic;
use SMCstylus\Blog\Model\TopicFactory;
use SMCstylus\Blog\Helper\Data;

/**
 * Class Save
 * @package SMCstylus\Blog\Controller\Adminhtml\Topic
 */
class Save extends Topic
{
    use \SMCstylus\Blog\Controller\Adminhtml\SavesFromAdmin;

    /**
     * JS helper
     *
     * @var Js
     */
    public $jsHelper;

    /**
     * Layout Factory
     *
     * @var LayoutFactory
     */
    public $layoutFactory;

    /**
     * Result Json Factory
     *
     * @var JsonFactory
     */
    public $resultJsonFactory;

    /**
     * @var Data
     */
    public $_helperData;

    /**
     * Save constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param Js $jsHelper
     * @param LayoutFactory $layoutFactory
     * @param JsonFactory $resultJsonFactory
     * @param TopicFactory $topicFactory
     * @param Data $helperData
     */
    public function __construct(
        Context $context,
        Registry $registry,
        Js $jsHelper,
        LayoutFactory $layoutFactory,
        JsonFactory $resultJsonFactory,
        TopicFactory $topicFactory,
        Data $helperData
    ) {
        parent::__construct($context, $registry, $topicFactory);

        $this->jsHelper          = $jsHelper;
        $this->layoutFactory     = $layoutFactory;
        $this->resultJsonFactory = $resultJsonFactory;
        $this->_helperData       = $helperData;
    }

    /**
     * @return $this|ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        if ($this->getRequest()->getPost('return_session_messages_only')) {
            $data = $this->modalData();
            $this->_helperData->handleSeoValueBeforeSave($data);

            return $this->saveFromModal(
                $this->initTopic()->addData($data),
                __('You saved the topic.'),
                __('Something went wrong while saving the topic.'),
                ['level' => 1, 'parent' => 0]
            );
        }

        $data = $this->getRequest()->getPost('topic');

        if (!$data) {
            return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/*/');
        }

        $this->_helperData->handleSeoValueBeforeSave($data);
        $topic = $this->initTopic()->addData($data);

        // Only touch the post list when the Posts tab submitted one: an empty
        // value is "no posts", null means the tab was never opened.
        $posts = $this->getRequest()->getPost('posts', null);
        if ($posts !== null) {
            $topic->setPostsData($this->jsHelper->decodeGridSerializedInput($posts));
        }

        return $this->saveFromForm($topic, $data, 'topic', __('The Topic has been saved.'), __('Something went wrong while saving the Topic.'));
    }
}
