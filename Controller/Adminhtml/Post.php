<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Post.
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
use SMCstylus\Blog\Model\PostFactory;

/**
 * Class Post
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class Post extends AbstractEntityAction
{
    /** Authorization level of a basic admin session */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::post';

    /**
     * Post Factory
     *
     * @var PostFactory
     */
    public $postFactory;

    /**
     * Post constructor.
     *
     * @param PostFactory $postFactory
     * @param Registry $coreRegistry
     * @param Context $context
     */
    public function __construct(
        PostFactory $postFactory,
        Registry $coreRegistry,
        Context $context
    ) {
        parent::__construct($context, $coreRegistry);

        $this->postFactory = $postFactory;
    }

    /**
     * A duplicate being saved starts from a blank record rather than the one it
     * was copied from. An unowned post falls to the administrator doing the
     * editing, and registration happens only once that owner is settled.
     *
     * @param bool $register
     * @param bool $isSave
     *
     * @return bool|\SMCstylus\Blog\Model\Post
     */
    protected function initPost($register = false, $isSave = false)
    {
        $postId = (int)$this->getRequest()->getParam('id');
        $duplicate = $this->getRequest()->getParam('post')['duplicate'] ?? null;
        $startBlank = $isSave && $duplicate;

        $post = $this->loadEntity(
            $this->postFactory,
            $startBlank ? null : $postId,
            'smcstylus_blog_post',
            __('This post no longer exists.')
        );

        if ($post === false) {
            return false;
        }

        if (!$post->getAuthorId()) {
            $post->setAuthorId($this->_auth->getUser()->getId());
        }

        if ($register) {
            $this->coreRegistry->register('smcstylus_blog_post', $post);
        }

        return $post;
    }
}
