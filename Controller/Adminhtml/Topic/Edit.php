<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Edit.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Topic;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\BuildsAdminPage;
use SMCstylus\Blog\Controller\Adminhtml\Topic;
use SMCstylus\Blog\Model\TopicFactory;

/**
 * Class Edit
 * @package SMCstylus\Blog\Controller\Adminhtml\Topic
 */
class Edit extends Topic
{
    use BuildsAdminPage;

    /**
     * Edit constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param PageFactory $resultPageFactory
     * @param TopicFactory $topicFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        PageFactory $resultPageFactory,
        TopicFactory $topicFactory
    ) {
        parent::__construct($context, $registry, $topicFactory);

        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * The topic edit form, restoring anything a failed save left behind.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $topic = $this->initTopic();
        if (!$topic) {
            return $this->missingRecordRedirect();
        }

        $data = $this->_session->getData('smcstylus_blog_topic_data', true);
        if (!empty($data)) {
            // Laid over the record as loaded, not in place of it: setData()
            // dropped every field the form had not resent, the id among them.
            $topic->addData($data);
        }

        $this->coreRegistry->register('smcstylus_blog_topic', $topic);

        $title = $topic->getId() ? $topic->getName() : __('SMCstylus Blog on Steroids | New Topic');

        return $this->adminPage('SMCstylus_Blog::topic', __('Topics'), $title);
    }
}
