<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Tabs.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Category\Edit;

use Exception;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Json\EncoderInterface;
use Magento\Framework\Registry;
use SMCstylus\Blog\Block\Adminhtml\AbstractEditTabs;
use SMCstylus\Blog\Model\Category;

/**
 * Class Tabs
 * @package SMCstylus\Blog\Block\Adminhtml\Category\Edit
 */
class Tabs extends AbstractEditTabs
{
    /**
     * @var string
     */
    protected $_template = 'Magento_Backend::widget/tabshoriz.phtml';

    /**
     * @var Registry
     */
    public $coreRegistry;

    /**
     * Tabs constructor.
     *
     * @param Registry $coreRegistry
     * @param Context $context
     * @param EncoderInterface $jsonEncoder
     * @param Session $authSession
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        EncoderInterface $jsonEncoder,
        Session $authSession,
        array $data = []
    ) {
        $this->coreRegistry = $coreRegistry;

        parent::__construct($context, $jsonEncoder, $authSession, $data);
    }

    /**
     * Initialize Tabs
     *
     * @return void
     */
    /**
     * @return string
     */
    protected function tabsElementId(): string
    {
        return 'category_info_tabs';
    }

    /**
     * @return \Magento\Framework\Phrase
     */
    protected function tabsTitle()
    {
        return __('Category Data');
    }

    /**
     * The category screen renders its tabs into its own container rather than
     * into the edit form.
     *
     * @return string
     */
    protected function tabsDestinationElementId(): string
    {
        return 'category_tab_content';
    }

    /**
     * Retrieve Blog Category object
     *
     * @return Category
     */
    public function getCategory()
    {
        return $this->coreRegistry->registry('category');
    }

    /**
     * @inheritdoc
     * @throws Exception
     */
    protected function _prepareLayout()
    {
        $this->addTab('category', [
            'label' => __('Category information'),
            'content' => $this->getLayout()
                ->createBlock(
                    Tab\Category::class,
                    'smcstylus_blog_category_edit_tab_category'
                )
                ->toHtml()
        ]);
        $this->addTab('post', [
            'label' => __('Posts (%1)', count((array) $this->getCategory()->getPostsPosition())),
            'content' => $this->getLayout()
                ->createBlock(
                    Tab\Post::class,
                    'smcstylus_blog_category_edit_tab_post'
                )
                ->toHtml()
        ]);

        // dispatch event add custom tabs
        $this->_eventManager->dispatch('adminhtml_smcstylus_blog_category_tabs', ['tabs' => $this]);

        return parent::_prepareLayout();
    }
}
