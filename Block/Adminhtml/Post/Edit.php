<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Edit.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Registry;
use SMCstylus\Blog\Model\Post;

/**
 * Class Edit
 * @package SMCstylus\Blog\Block\Adminhtml\Post
 */
class Edit extends Container
{
    /**
     * Core registry
     *
     * @var Registry
     */
    public $coreRegistry;

    /**
     * constructor
     *
     * @param Registry $coreRegistry
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        Registry $coreRegistry,
        Context $context,
        array $data = []
    ) {
        $this->coreRegistry = $coreRegistry;

        parent::__construct($context, $data);
    }

    /**
     * Initialize Post edit block
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_blockGroup = 'SMCstylus_Blog';
        $this->_controller = 'adminhtml_post';

        parent::_construct();

        if (!$this->getRequest()->getParam('history')) {
            $post = $this->coreRegistry->registry('smcstylus_blog_post');

            $this->buttonList->remove('save');
            $this->buttonList->add(
                'save',
                [
                    'label' => __('Save'),
                    'class' => 'save primary',
                    'data_attribute' => [
                        'mage-init' => [
                            'button' => [
                                'event' => 'save',
                                'target' => '#edit_form'
                            ]
                        ]
                    ],
                    'class_name' => \Magento\Ui\Component\Control\Container::SPLIT_BUTTON,
                    'options' => $this->getOptions($post),
                ],
                -100
            );

            $this->buttonList->add(
                'save-and-continue',
                [
                    'label' => __('Save and Continue Edit'),
                    'class' => 'save',
                    'data_attribute' => [
                        'mage-init' => [
                            'button' => [
                                'event' => 'saveAndContinueEdit',
                                'target' => '#edit_form'
                            ]
                        ]
                    ]
                ],
                -100
            );
            if ($post?->getId() && !$this->_request->getParam('duplicate')) {
                // Deleting from here is indirect now: the post goes to the
                // bin, and only Empty Bin on the Bin page removes it for good.
                $this->buttonList->update('delete', 'label', __('Move to Bin'));
                $this->buttonList->update(
                    'delete',
                    'onclick',
                    sprintf(
                        "deleteConfirm('%s', '%s')",
                        __('Move this post to the bin? It can be restored from the Bin page.'),
                        $this->getUrl('smcstylus_blog/post/moveToBin', ['id' => $post->getId()])
                    )
                );
                $this->buttonList->add(
                    'duplicate',
                    [
                        'label' => __('Duplicate'),
                        'class' => 'duplicate',
                        'onclick' => sprintf(
                            "location.href = '%s';",
                            $this->getUrl('*/*/duplicate', ['id' => $post->getId()])
                        ),
                    ],
                    -101
                );
            } else {
                $this->buttonList->remove('delete');
            }
        }
    }

    /**
     * Retrieve options
     *
     * @param Post $post
     *
     * @return array
     */
    protected function getOptions($post)
    {
        $options = [];

        // A draft is a saved post's state; a new or duplicated one has none yet.
        if ($post?->getId() && !$this->_request->getParam('duplicate')) {
            $options[] = $this->saveOption('save_and_draft', __('Save as Draft'), 'draft');
        }

        // The label had a stray leading space: " Save & add History".
        $options[] = $this->saveOption('save_and_history', __('Save & add History'), 'add');

        return $options;
    }

    /**
     * A split-button entry that submits the edit form with an `action`.
     */
    private function saveOption(string $id, $label, string $action): array
    {
        return [
            'id_hard' => $id,
            'label' => $label,
            'data_attribute' => ['mage-init' => ['button' => [
                'event' => 'save',
                'target' => '#edit_form',
                'eventData' => ['action' => ['args' => ['action' => $action]]],
            ]]],
        ];
    }

    /**
     * The editor's heading: the revision or the post being edited, or a new
     * post. It read "New Post" over every existing post and "Edit Post" only
     * over a duplicate.
     *
     * @return \Magento\Framework\Phrase
     */
    public function getHeaderText()
    {
        $post = $this->coreRegistry->registry('smcstylus_blog_post');
        if ($this->getRequest()->getParam('history')) {
            return __("Edit History Post '%1'", $this->escapeHtml($post->getName()));
        }

        return $post?->getId() ? __("Edit Post '%1'", $this->escapeHtml($post->getName())) : __('New Post');
    }

    /**
     * An edit saves over the post it shows; one opened from the post's
     * history also names the post the revision belongs to.
     *
     * Duplicating saves the copy at once and opens it like any other post,
     * so no "duplicate" state reaches this form - that branch was dead.
     *
     * @return string
     */
    public function getFormActionUrl()
    {
        $post = $this->coreRegistry->registry('smcstylus_blog_post');
        if (!$post?->getId()) {
            return parent::getFormActionUrl();
        }

        $params = ['id' => $post->getId()];
        if ($this->getRequest()->getParam('history')) {
            $params['post_id'] = $this->getRequest()->getParam('post_id');
        }

        return $this->getUrl('*/*/save', $params);
    }
}
