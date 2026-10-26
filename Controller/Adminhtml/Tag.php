<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Tag.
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
use SMCstylus\Blog\Model\TagFactory;

/**
 * Class Tag
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class Tag extends AbstractEntityAction
{
    /** Authorization level of a basic admin session */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::tag';

    /**
     * Tag Factory
     *
     * @var TagFactory
     */
    public $tagFactory;

    /**
     * Tag constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param TagFactory $tagFactory
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        TagFactory $tagFactory
    ) {
        parent::__construct($context, $coreRegistry);

        $this->tagFactory = $tagFactory;
    }

    /**
     * @param bool $register
     *
     * @return bool|\SMCstylus\Blog\Model\Tag
     */
    protected function initTag($register = false)
    {
        return $this->loadEntity(
            $this->tagFactory,
            (int)$this->getRequest()->getParam('id'),
            'smcstylus_blog_tag',
            __('This tag no longer exists.'),
            (bool)$register
        );
    }
}
