<?php
/**
 * SMCstylus_Blog – Controller: an author deletes a post of their own.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Post;

use Exception;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use SMCstylus\Blog\Controller\Concern\ActsForCustomerAuthor;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\PostFactory;

class DeletePost extends Action
{
    use ActsForCustomerAuthor;

    /**
     * @var PostFactory
     */
    private $postFactory;

    /**
     * @var Data
     */
    private $_helperBlog;

    /**
     * @var FormKeyValidator
     */
    private $formKeyValidator;

    public function __construct(
        Context $context,
        PostFactory $postFactory,
        Data $helperData,
        FormKeyValidator $formKeyValidator
    ) {
        $this->_helperBlog = $helperData;
        $this->postFactory = $postFactory;
        $this->formKeyValidator = $formKeyValidator;

        parent::__construct($context);
    }

    public function execute()
    {
        if (!$this->getRequest()->isPost() || !$this->formKeyValidator->validate($this->getRequest())) {
            return $this->answer(0, __('Invalid form key. Please refresh the page.'));
        }

        $author = $this->customerAuthor();
        $post = $this->postFactory->create()->load((int)$this->getRequest()->getParam('post_id'));

        if (!$author || !$this->wrote($author, $post)) {
            return $this->answer(0, __('You can only delete your own posts.'));
        }

        $postId = (int)$post->getId();

        try {
            $post->delete();
        } catch (Exception $e) {
            return $this->answer(0, __('%1', $e->getMessage()));
        }

        return $this->answer(1, __('The post has been deleted.'), ['post_id' => $postId]);
    }
}
