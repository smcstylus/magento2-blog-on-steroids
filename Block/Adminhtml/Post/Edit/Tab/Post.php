<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Post.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab;

use DateTimeZone;
use Exception;
use Magento\Backend\Block\Store\Switcher\Form\Renderer\Fieldset\Element;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Block\Widget\Tab\TabInterface;
use Magento\Backend\Model\Auth\Session;
use Magento\Cms\Model\Page\Source\PageLayout as BasePageLayout;
use Magento\Cms\Model\Wysiwyg\Config;
use Magento\Config\Model\Config\Source\Design\Robots;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\System\Store;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\Category;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\Tag;
use SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\Topic;
use SMCstylus\Blog\Helper\Image;
use SMCstylus\Blog\Model\Config\Source\Author;
use SMCstylus\Blog\Model\Config\Source\AuthorStatus;

/**
 * Class Post
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab
 */
class Post extends Generic implements TabInterface
{
    /**
     * Wysiwyg config
     *
     * @var Config
     */
    public $wysiwygConfig;

    /**
     * Country options
     *
     * @var Yesno
     */
    public $booleanOptions;

    /**
     * @var Robots
     */
    public $metaRobotsOptions;

    /**
     * @var Store
     */
    public $systemStore;

    /**
     * @var Session
     */
    protected $authSession;

    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * @var DateTime
     */
    protected $_date;

    /**
     * @var BasePageLayout
     */
    protected $_layoutOptions;

    /**
     * @var Author
     */
    protected $_author;

    /**
     * @var AuthorStatus
     */
    protected $_status;

    /**
     * Post constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param Session $authSession
     * @param DateTime $dateTime
     * @param BasePageLayout $layoutOption
     * @param FormFactory $formFactory
     * @param Config $wysiwygConfig
     * @param Yesno $booleanOptions
     * @param Robots $metaRobotsOptions
     * @param Store $systemStore
     * @param Image $imageHelper
     * @param Author $author
     * @param AuthorStatus $status
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        Session $authSession,
        DateTime $dateTime,
        BasePageLayout $layoutOption,
        FormFactory $formFactory,
        Config $wysiwygConfig,
        Yesno $booleanOptions,
        Robots $metaRobotsOptions,
        Store $systemStore,
        Image $imageHelper,
        Author $author,
        AuthorStatus $status,
        array $data = []
    ) {
        $this->wysiwygConfig     = $wysiwygConfig;
        $this->booleanOptions    = $booleanOptions;
        $this->metaRobotsOptions = $metaRobotsOptions;
        $this->systemStore       = $systemStore;
        $this->authSession       = $authSession;
        $this->_date             = $dateTime;
        $this->_layoutOptions    = $layoutOption;
        $this->imageHelper       = $imageHelper;
        $this->_author           = $author;
        $this->_status           = $status;

        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * @inheritdoc
     * @throws Exception
     */
    protected function _prepareForm()
    {
        /** @var \SMCstylus\Blog\Model\Post $post */
        $post = $this->_coreRegistry->registry('smcstylus_blog_post');

        /** @var Form $form */
        $form = $this->_formFactory->create();

        $form->setHtmlIdPrefix('post_');
        $form->setFieldNameSuffix('post');

        // ============================================================
        // The form is organised as cards, WordPress style: the writing
        // fields flow in the centre column, and everything about
        // publishing sits in cards that a small layout script moves into
        // the right-hand column. Field configuration is untouched; only
        // the grouping changed.
        // ============================================================

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => __('Post Information'),
            'class'  => 'fieldset-wide smc-main-plain'
        ]);

        if ($this->_request->getParam('duplicate')) {
            $fieldset->addField('duplicate', 'hidden', [
                'name'  => 'duplicate',
                'value' => 1
            ]);
        }
        $fieldset->addField('name', 'text', [
            'name'     => 'name',
            'label'    => __('Title'),
            'title'    => __('Title'),
            'required' => true
        ]);
        $fieldset->addField('url_key', 'text', [
            'name'  => 'url_key',
            'label' => __('URL Key'),
            'title' => __('URL Key')
        ]);
        $wysiwygConfig = $this->wysiwygConfig->getConfig([
            'add_variables'  => false,
            'add_widgets'    => true,
            'add_directives' => true
        ]);
        $tinymceConfig = (array) $wysiwygConfig->getData('tinymce');
        $tinymceConfig['plugins'] = implode(' ', array_unique(array_filter(array_merge(
            preg_split('/\s+/', (string) ($tinymceConfig['plugins'] ?? '')),
            ['anchor', 'fullscreen', 'hr', 'image', 'preview', 'searchreplace']
        ))));
        $tinymceConfig['toolbar'] = 'undo redo | styleselect | fontsizeselect | lineheight | forecolor backcolor | '
            . 'bold italic underline strikethrough | subscript superscript | '
            . 'alignleft aligncenter alignright alignjustify | numlist bullist blockquote | '
            . 'link unlink anchor | image media table charmap | hr | removeformat | '
            . 'searchreplace code fullscreen preview';
        $wysiwygConfig->setData('tinymce', $tinymceConfig);

        $wysiwygSettings = (array) $wysiwygConfig->getData('settings');
        $wysiwygSettings['style_formats'] = [
            [
                'title' => (string) __('Headings'),
                'items' => [
                    ['title' => (string) __('Heading 1'), 'block' => 'h1'],
                    ['title' => (string) __('Heading 2'), 'block' => 'h2'],
                    ['title' => (string) __('Heading 3'), 'block' => 'h3'],
                    ['title' => (string) __('Heading 4'), 'block' => 'h4'],
                    ['title' => (string) __('Heading 5'), 'block' => 'h5'],
                    ['title' => (string) __('Heading 6'), 'block' => 'h6']
                ]
            ],
            [
                'title' => (string) __('Inline'),
                'items' => [
                    ['title' => (string) __('Bold'), 'inline' => 'strong'],
                    ['title' => (string) __('Italic'), 'inline' => 'em'],
                    ['title' => (string) __('Underline'), 'inline' => 'span', 'styles' => ['text-decoration' => 'underline']],
                    ['title' => (string) __('Strikethrough'), 'inline' => 'span', 'styles' => ['text-decoration' => 'line-through']],
                    ['title' => (string) __('Superscript'), 'inline' => 'sup'],
                    ['title' => (string) __('Subscript'), 'inline' => 'sub'],
                    ['title' => (string) __('Code'), 'inline' => 'code']
                ]
            ],
            [
                'title' => (string) __('Blocks'),
                'items' => [
                    ['title' => (string) __('Paragraph'), 'block' => 'p'],
                    ['title' => (string) __('Blockquote'), 'block' => 'blockquote'],
                    ['title' => (string) __('Div'), 'block' => 'div'],
                    ['title' => (string) __('Pre'), 'block' => 'pre']
                ]
            ],
            [
                'title' => (string) __('Callouts'),
                'items' => [
                    ['title' => (string) __('Tip'), 'block' => 'p', 'classes' => 'smcblog-callout smcblog-callout--tip'],
                    ['title' => (string) __('Warning'), 'block' => 'p', 'classes' => 'smcblog-callout smcblog-callout--warning']
                ]
            ],
            [
                'title' => (string) __('Align'),
                'items' => [
                    ['title' => (string) __('Left'), 'selector' => 'p,h1,h2,h3,h4,h5,h6,blockquote,div,pre', 'styles' => ['text-align' => 'left']],
                    ['title' => (string) __('Center'), 'selector' => 'p,h1,h2,h3,h4,h5,h6,blockquote,div,pre', 'styles' => ['text-align' => 'center']],
                    ['title' => (string) __('Right'), 'selector' => 'p,h1,h2,h3,h4,h5,h6,blockquote,div,pre', 'styles' => ['text-align' => 'right']],
                    ['title' => (string) __('Justify'), 'selector' => 'p,h1,h2,h3,h4,h5,h6,blockquote,div,pre', 'styles' => ['text-align' => 'justify']]
                ]
            ]
        ];
        $wysiwygSettings['content_style'] = trim((string) ($wysiwygSettings['content_style'] ?? '') . ' '
            . '.smcblog-callout{margin:1.5rem 0;padding:1rem 1.25rem;border-left:4px solid;border-radius:2px}'
            . '.smcblog-callout--tip{border-color:#2c7da0;background:#eef8fc}'
            . '.smcblog-callout--warning{border-color:#c58016;background:#fff8e8}');
        $wysiwygConfig->setData('settings', $wysiwygSettings);

        $fieldset->addField('post_style', 'textarea', [
            'name'  => 'post_style',
            'label' => __('Style'),
            'title' => __('Style'),
            'note'  => __('CSS entered here is loaded after the post content so it can override the standard Blog styles.'),
            'rows'  => 8
        ]);
        $fieldset->addField('post_content', 'editor', [
            'name'   => 'post_content',
            'label'  => __('Content'),
            'title'  => __('Content'),
            'config' => $wysiwygConfig
        ]);
        $fieldset->addField('short_description', 'textarea', [
            'name'  => 'short_description',
            'label' => __('Short Description'),
            'title' => __('Short Description')
        ]);

        // --- centre column cards: the taxonomy ---

        $categoriesFieldset = $form->addFieldset('categories_fieldset', [
            'legend' => __('Categories'),
            'class'  => 'smc-card smc-card--terms'
        ]);
        $categoriesFieldset->addField('categories_ids', Category::class, [
            'name'  => 'categories_ids',
            'label' => __('Categories'),
            'title' => __('Categories'),
        ]);
        if (!$post->getCategoriesIds()) {
            $post->setCategoriesIds($post->getCategoryIds());
        }

        $topicsFieldset = $form->addFieldset('topics_fieldset', [
            'legend' => __('Topics'),
            'class'  => 'smc-card smc-card--terms'
        ]);
        $topicsFieldset->addField('topics_ids', Topic::class, [
            'name'  => 'topics_ids',
            'label' => __('Topics'),
            'title' => __('Topics'),
        ]);
        if (!$post->getTopicsIds()) {
            $post->setTopicsIds($post->getTopicIds());
        }

        $tagsFieldset = $form->addFieldset('tags_fieldset', [
            'legend' => __('Tags'),
            'class'  => 'smc-card smc-card--terms'
        ]);
        $tagsFieldset->addField('tags_ids', Tag::class, [
            'name'  => 'tags_ids',
            'label' => __('Tags'),
            'title' => __('Tags'),
        ]);
        if (!$post->getTagsIds()) {
            $post->setTagsIds($post->getTagIds());
        }

        // --- right column: Publish ---

        $publishFieldset = $form->addFieldset('publish_fieldset', [
            'legend' => __('Publish'),
            'class'  => 'smc-card smc-card--side'
        ]);

        // Save Draft sets the status to Pending and saves; Preview opens
        // the storefront page for the store picked below. Both are wired
        // in js/post/form-cards-v215.js.
        $topActions = '<div class="smc-pub-actions">'
            . '<button type="button" id="smc-save-draft" class="action-secondary">'
            . $this->escapeHtml(__('Save Draft')) . '</button>';
        if ($post->getId()) {
            $topActions .= '<button type="button" id="smc-preview-post" class="action-secondary"'
                . ' data-url="' . $this->escapeHtmlAttr(
                    $this->getUrl('smcstylus_blog/post/previewUrl', ['id' => $post->getId()])
                ) . '">' . $this->escapeHtml(__('Preview')) . '</button>';
        }
        $topActions .= '</div>';
        $publishFieldset->addField('smc_publish_actions', 'note', ['text' => $topActions]);

        $publishFieldset->addField('enabled', 'select', [
            'name'   => 'enabled',
            'label'  => __('Status'),
            'title'  => __('Status'),
            'values' => $this->_status->toOptionArray()
        ]);
        if (!$post->hasData('enabled')) {
            $post->setEnabled(1);
        }
        $publishFieldset->addField(
            'publish_date',
            'date',
            [
                'name'        => 'publish_date',
                'label'       => __('Publish Date'),
                'title'       => __('Publish Date'),
                'date_format' => 'yyyy-MM-dd',
                'timezone'    => false,
                'time_format' => 'hh:mm:ss'
            ]
        );

        if ($this->_storeManager->isSingleStoreMode()) {
            $publishFieldset->addField('store_ids', 'hidden', [
                'name'  => 'store_ids',
                'value' => $this->_storeManager->getStore()->getId()
            ]);
        } else {
            /** @var RendererInterface $rendererBlock */
            $rendererBlock = $this->getLayout()->createBlock(Element::class);
            $publishFieldset->addField('store_ids', 'multiselect', [
                'name'   => 'store_ids',
                'label'  => __('Store Views'),
                'title'  => __('Store Views'),
                'values' => $this->systemStore->getStoreValuesForForm(false, true)
            ])->setRenderer($rendererBlock);

            if (!$post->hasData('store_ids')) {
                $post->setStoreIds(0);
            }
        }

        $publishFieldset->addField('author_id', 'select', [
            'name'     => 'author_id',
            'label'    => __('Author'),
            'title'    => __('Author'),
            'required' => true,
            'values'   => $this->_author->toOptionArray()
        ]);
        $publishFieldset->addField('translation_group_id', 'text', [
            'name'  => 'translation_group_id',
            'label' => __('Translation Group ID'),
            'title' => __('Translation Group ID'),
            'class' => 'validate-digits',
            'note'  => __('Use the same ID to correlate this post with versions in other languages.')
        ]);

        // The related products panel itself lives in the left column, under
        // the tab navigation, so it stays in sight on every tab. Only the
        // value travels with the form: the panel writes {id: position} JSON
        // into this input, and Save reads it. The input is raw HTML rather
        // than a form field so its name stays unprefixed, which is what Save
        // reads; left empty, Save keeps the stored relations, so a page
        // where the panel never ran changes nothing.
        $publishFieldset->addField('selected_products_positions_holder', 'note', [
            'text' => '<input type="hidden" name="selected_products_positions"'
                . ' id="selected_products_positions" value=""/>',
        ]);

        // Publish is a plain save: the status stays whatever the Status
        // dropdown says. Move to Bin switches the post off and parks it on
        // the Bin page; nothing is deleted until the bin is emptied there.
        $bottomActions = '<div class="smc-pub-footer">';
        if ($post->getId() && !$this->_request->getParam('duplicate')) {
            $bottomActions .= '<a href="#" id="smc-move-to-bin" data-url="'
                . $this->escapeHtmlAttr(
                    $this->getUrl('smcstylus_blog/post/moveToBin', ['id' => $post->getId()])
                ) . '">' . $this->escapeHtml(__('Move to Bin')) . '</a>';
        } else {
            $bottomActions .= '<span></span>';
        }
        $bottomActions .= '<button type="button" id="smc-publish" class="action-primary">'
            . $this->escapeHtml(__('Publish')) . '</button></div>';
        $publishFieldset->addField('smc_publish_footer', 'note', ['text' => $bottomActions]);

        // --- right column: Featured Image ---

        $imageFieldset = $form->addFieldset('image_fieldset', [
            'legend' => __('Featured Image'),
            'class'  => 'smc-card smc-card--side'
        ]);
        $imageFieldset->addField('image', \SMCstylus\Blog\Block\Adminhtml\Renderer\Image::class, [
            'name'  => 'image',
            'label' => __('Image'),
            'title' => __('Image'),
            'path'  => $this->imageHelper->getBaseMediaPath(Image::TEMPLATE_MEDIA_TYPE_POST),
            'note'  => __('The appropriate size is 265px * 250px.')
        ]);

        // --- right column: Discussion ---

        $discussionFieldset = $form->addFieldset('discussion_fieldset', [
            'legend' => __('Discussion'),
            'class'  => 'smc-card smc-card--side'
        ]);
        $discussionFieldset->addField('allow_comment', 'select', [
            'name'   => 'allow_comment',
            'label'  => __('Allow comments'),
            'title'  => __('Allow comments'),
            'values' => $this->booleanOptions->toOptionArray(),
        ]);
        $discussionFieldset->addField('in_rss', 'select', [
            'name'   => 'in_rss',
            'label'  => __('In RSS'),
            'title'  => __('In RSS'),
            'values' => $this->booleanOptions->toOptionArray(),
        ]);

        $this->_eventManager->dispatch('after_adminhtml_blog_post_info_tab', ['fieldset' => $fieldset]);

        $designFieldset = $form->addFieldset('design_fieldset', [
            'legend' => __('Design'),
            'class'  => 'smc-card smc-card--side',
        ]);

        $designFieldset->addField('layout', 'select', [
            'name'   => 'layout',
            'label'  => __('Layout'),
            'title'  => __('Layout'),
            'values' => $this->_layoutOptions->toOptionArray()
        ]);

        $seoFieldset = $form->addFieldset('seo_fieldset', [
            'legend' => __('Search Engine Optimization'),
            'class'  => 'smc-card smc-card--seo',
        ]);

        $seoFieldset->addField('meta_title', 'text', [
            'name'  => 'meta_title',
            'label' => __('Meta Title'),
            'title' => __('Meta Title'),
            'note'  => __('If left empty, the post name will be used as meta title.')
        ]);
        $seoFieldset->addField('meta_description', 'textarea', [
            'name'  => 'meta_description',
            'label' => __('Meta Description'),
            'title' => __('Meta Description'),
            'note'  => __('Maximum 255 characters recommended for search engines.')
        ]);
        $seoFieldset->addField('meta_keywords', 'textarea', [
            'name'  => 'meta_keywords',
            'label' => __('Meta Keywords'),
            'title' => __('Meta Keywords'),
            'note'  => __('Comma-separated keywords for search engines.')
        ]);
        $seoFieldset->addField('meta_robots', 'select', [
            'name'   => 'meta_robots',
            'label'  => __('Meta Robots'),
            'title'  => __('Meta Robots'),
            'values' => $this->metaRobotsOptions->toOptionArray()
        ]);

        if (!$post->getId()) {
            $post->addData([
                'allow_comment' => 0,
                'in_rss' => 0,
            ]);
        }

        /** Get the public_date from database */
        if ($post->getData('publish_date')) {
            $publicDateTime = new \DateTime($post->getData('publish_date'), new DateTimeZone('UTC'));
            $publicDateTime->setTimezone(new DateTimeZone($this->_localeDate->getConfigTimezone()));
            $publicDateTime = $publicDateTime->format('m/d/Y H:i:s');
            $post->setData('publish_date', $publicDateTime);
        }

        $form->addValues($post->getData());
        $this->setForm($form);

        $this->_eventManager->dispatch('adminhtml_blog_edit_form_prepare_form', ['block' => $this]);

        return parent::_prepareForm();
    }

    /**
     * Prepare label for tab
     *
     * @return string
     */
    public function getTabLabel()
    {
        return __('Post');
    }

    /**
     * Prepare title for tab
     *
     * @return string
     */
    public function getTabTitle()
    {
        return $this->getTabLabel();
    }

    /**
     * Can show tab in tabs
     *
     * @return boolean
     */
    public function canShowTab()
    {
        return true;
    }

    /**
     * Tab is hidden
     *
     * @return boolean
     */
    public function isHidden()
    {
        return false;
    }
}
