<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Comment.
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
use SMCstylus\Blog\Model\CommentFactory;

/**
 * Class Comment
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class Comment extends AbstractEntityAction
{
    /** Authorization level of a basic admin session */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::comment';

    /**
     * @var CommentFactory
     */
    public $commentFactory;

    /**
     * Comment constructor.
     *
     * @param CommentFactory $commentFactory
     * @param Registry $coreRegistry
     * @param Context $context
     */
    public function __construct(
        CommentFactory $commentFactory,
        Registry $coreRegistry,
        Context $context
    ) {
        parent::__construct($context, $coreRegistry);

        $this->commentFactory = $commentFactory;
    }

    /**
     * The id is passed through as it arrived, uncast, to keep the original
     * lookup behaviour for non-numeric values.
     *
     * @param bool $register
     *
     * @return bool|\SMCstylus\Blog\Model\Comment
     */
    protected function initComment($register = false)
    {
        return $this->loadEntity(
            $this->commentFactory,
            $this->getRequest()->getParam('id'),
            'smcstylus_blog_comment',
            __('This comment no longer exists.'),
            (bool)$register
        );
    }
}
