<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Delete.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Author;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Registry;
use SMCstylus\Blog\Controller\Adminhtml\Author;
use SMCstylus\Blog\Model\AuthorFactory;
use SMCstylus\Blog\Model\PostFactory;

/**
 * Class Delete
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class Delete extends Author
{
    use \SMCstylus\Blog\Controller\Adminhtml\DeletesRecord;

    /**
     * @var PostFactory
     */
    protected $_postFactory;

    /**
     * Delete constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param AuthorFactory $authorFactory
     * @param PostFactory $postFactory
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        AuthorFactory $authorFactory,
        PostFactory $postFactory
    ) {
        parent::__construct($context, $coreRegistry, $authorFactory);

        $this->_postFactory = $postFactory;
    }

    /**
     * @return Redirect
     */
    public function execute()
    {
        $author = $this->authorFactory->create()->load((int)$this->getRequest()->getParam('id'));
        $posts = $author->getId()
            ? (int)$this->_postFactory->create()->getCollection()->addFieldToFilter('author_id', (int)$author->getId())->getSize()
            : 0;

        return $this->deleteRecord(
            $author,
            __('The Author has been deleted.'),
            __('Author to delete was not found.'),
            $posts ? __('You can not delete this author. This is the author of %1 post(s)', $posts) : null
        );
    }
}
