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

namespace SMCstylus\Blog\Controller\Adminhtml\Tag;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Controller\Adminhtml\BuildsAdminPage;
use SMCstylus\Blog\Controller\Adminhtml\Tag;
use SMCstylus\Blog\Model\TagFactory;

/**
 * Class Edit
 * @package SMCstylus\Blog\Controller\Adminhtml\Tag
 */
class Edit extends Tag
{
    use BuildsAdminPage;

    /**
     * Edit constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param TagFactory $tagFactory
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        TagFactory $tagFactory,
        PageFactory $resultPageFactory
    ) {
        parent::__construct($context, $registry, $tagFactory);

        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * The tag edit form, restoring anything a failed save left behind.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $tag = $this->initTag();
        if (!$tag) {
            return $this->missingRecordRedirect();
        }

        $data = $this->_session->getData('smcstylus_blog_tag_data', true);
        if (!empty($data)) {
            // Laid over the record as loaded, not in place of it: setData()
            // dropped every field the form had not resent, the id among them.
            $tag->addData($data);
        }

        $this->coreRegistry->register('smcstylus_blog_tag', $tag);

        $title = $tag->getId() ? $tag->getName() : __('SMCstylus Blog on Steroids | New Tag');

        return $this->adminPage('SMCstylus_Blog::tag', __('Tags'), $title);
    }
}
