<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Category.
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
use SMCstylus\Blog\Model\CategoryFactory;

/**
 * Class Category
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class Category extends AbstractEntityAction
{
    /** Authorization level of a basic admin session */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::category';

    /**
     * @var CategoryFactory
     */
    public $categoryFactory;

    /**
     * Category constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param CategoryFactory $categoryFactory
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        CategoryFactory $categoryFactory
    ) {
        parent::__construct($context, $coreRegistry);

        $this->categoryFactory = $categoryFactory;
    }

    /**
     * Categories are reachable as either `id` or `category_id`, and a
     * duplicate being saved deliberately starts from a blank record rather
     * than the one it was copied from.
     *
     * Registered under the bare `category` key, which is what the category
     * blocks read - not the `smcstylus_blog_*` convention.
     *
     * @param bool $register
     * @param bool $isSave
     *
     * @return bool|\SMCstylus\Blog\Model\Category
     */
    public function initCategory($register = false, $isSave = false)
    {
        $categoryId = (int)($this->getRequest()->getParam('id')
            ?: $this->getRequest()->getParam('category_id'));

        $startBlank = $this->getRequest()->getParam('duplicate') && $isSave;

        return $this->loadEntity(
            $this->categoryFactory,
            $startBlank ? null : $categoryId,
            'category',
            __('This category no longer exists.'),
            (bool)$register
        );
    }
}
