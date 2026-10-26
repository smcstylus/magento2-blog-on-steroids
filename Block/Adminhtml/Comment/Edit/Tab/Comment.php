<?php
/**
 * SMCstylus_Blog – Block: a comment, as the admin reviews it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Comment\Edit\Tab;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use SMCstylus\Blog\Model\Comment as CommentModel;
use SMCstylus\Blog\Model\Config\Source\Comments\Status;
use SMCstylus\Blog\Model\Post;
use SMCstylus\Blog\Model\PostFactory;

/**
 * Who wrote the comment and where, its status and its text. Only the status
 * and the text are the admin's to change.
 */
class Comment extends Generic implements TabInterface
{
    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var PostFactory
     */
    private $postFactory;

    /**
     * @var Status
     */
    private $commentStatus;

    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        CustomerRepositoryInterface $customerRepository,
        PostFactory $postFactory,
        Status $commentStatus,
        array $data = []
    ) {
        $this->customerRepository = $customerRepository;
        $this->postFactory = $postFactory;
        $this->commentStatus = $commentStatus;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        /** @var CommentModel $comment */
        $comment = $this->_coreRegistry->registry('smcstylus_blog_comment');
        $post = $this->postFactory->create()->load($comment->getPostId());

        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('comment_');
        $form->setFieldNameSuffix('comment');
        $fieldset = $form->addFieldset('base_fieldset', ['legend' => __('Comment Details'), 'class' => 'fieldset-wide']);

        if ($comment->getId()) {
            $fieldset->addField('comment_id', 'hidden', ['name' => 'comment_id']);
        }

        $fieldset->addField('post_name', 'note', [
            'name' => 'post_name',
            'label' => __('Post'),
            'text' => $this->link($this->getUrl('smcstylus_blog/post/edit', ['id' => $comment->getPostId()]), (string)$post->getName()),
        ]);
        $fieldset->addField('customer_name', 'note', [
            'name' => 'customer_name',
            'label' => __('Customer'),
            'text' => $this->author($comment),
        ]);
        $fieldset->addField('status', 'select', [
            'name' => 'status',
            'label' => __('Status'),
            'required' => true,
            'values' => $this->commentStatus->toArray(),
        ]);
        $fieldset->addField('content', 'textarea', [
            'name' => 'content',
            'label' => __('Content'),
            'required' => true,
            'style' => 'height:24em;',
        ]);
        $fieldset->addField('view_front', 'note', [
            'name' => 'view_front',
            'label' => __('View On Front End'),
            'text' => $this->whereShown($comment, $post),
        ]);

        $form->addValues($comment->getData());
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * The customer's name, linked to their account, and email; a guest's as
     * they typed them. A customer since deleted used to take the page down.
     */
    private function author(CommentModel $comment): string
    {
        $customer = $this->customer((int)$comment->getCustomerId());

        if ($customer) {
            return $this->link(
                $this->getUrl('customer/index/edit', ['id' => $customer->getId(), 'active_tab' => 'review']),
                $customer->getFirstname() . ' ' . $customer->getLastname()
            ) . ' ' . $this->mailto((string)$customer->getEmail());
        }

        $name = trim((string)$comment->getUserName());

        return ($name === '' ? 'Guest' : $this->escapeHtml($name)) . ' ' . $this->mailto((string)$comment->getUserEmail());
    }

    private function customer(int $id): ?CustomerInterface
    {
        if (!$id) {
            return null;
        }

        try {
            return $this->customerRepository->getById($id);
        } catch (NoSuchEntityException $e) {
            return null;
        }
    }

    /**
     * The post's page in each store view the comment was written in.
     * Comparing the store's id to the stored text with `===` never matched,
     * so no link ever showed.
     */
    private function whereShown(CommentModel $comment, Post $post): string
    {
        if (!$post->getId()) {
            return '';
        }

        $links = [];

        foreach ($this->_storeManager->getStores() as $store) {
            if (in_array((string)$store->getId(), explode(',', (string)$comment->getStoreIds()), true)) {
                $links[] = $this->link(
                    $post->getUrl($store->getId()) . '#cmt-id-' . $comment->getId(),
                    'View in store ' . $store->getName()
                );
            }
        }

        return implode('<br>', $links);
    }

    private function link(string $url, string $text): string
    {
        return sprintf(
            '<a href="%s" target="_blank" rel="noopener">%s</a>',
            $this->escapeUrl($url),
            $this->escapeHtml($text)
        );
    }

    private function mailto(string $email): string
    {
        return $email === '' ? '' : sprintf(
            '<a href="mailto:%1$s">(%1$s)</a>',
            $this->escapeHtml($email)
        );
    }

    public function getTabLabel()
    {
        return __('Comment');
    }

    public function getTabTitle()
    {
        return $this->getTabLabel();
    }

    public function canShowTab()
    {
        return true;
    }

    public function isHidden()
    {
        return false;
    }
}
