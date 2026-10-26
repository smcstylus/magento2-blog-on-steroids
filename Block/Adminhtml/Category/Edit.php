<?php
/**
 * SMCstylus_Blog – Block: the frame around the category form.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Category;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Registry;

/**
 * The category form sits beside the tree and brings its own buttons, so the
 * frame keeps only "Duplicate".
 */
class Edit extends Container
{
    /**
     * @var Registry
     */
    public $coreRegistry;

    public function __construct(Registry $coreRegistry, Context $context, array $data = [])
    {
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context, $data);
    }

    protected function _construct()
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'SMCstylus_Blog';
        $this->_controller = 'adminhtml_category';
        parent::_construct();

        foreach (['delete', 'back', 'reset', 'save'] as $button) {
            $this->buttonList->remove($button);
        }

        $category = $this->coreRegistry->registry('category');

        if ($category->getId() && !$category->getDuplicate()) {
            $this->buttonList->add('duplicate', [
                'label' => __('Duplicate'),
                'class' => 'duplicate',
                'onclick' => sprintf("location.href = '%s';", $this->getUrl('*/*/duplicate', [
                    'id' => $category->getId(),
                    'duplicate' => true,
                    'parent' => $category->getParentId(),
                ])),
            ], -101);
        }
    }
}
