<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Author.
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
use SMCstylus\Blog\Model\AuthorFactory;

/**
 * Class Author
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class Author extends AbstractEntityAction
{
    /** Authorization level of a basic admin session */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::author';

    /**
     * @var AuthorFactory
     */
    public $authorFactory;

    /**
     * Author constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     * @param AuthorFactory $authorFactory
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        AuthorFactory $authorFactory
    ) {
        parent::__construct($context, $coreRegistry);

        $this->authorFactory = $authorFactory;
    }

    /**
     * @param bool $register
     *
     * @return bool|\SMCstylus\Blog\Model\Author
     */
    public function initAuthor($register = false)
    {
        return $this->loadEntity(
            $this->authorFactory,
            (int)$this->getRequest()->getParam('id'),
            'smcstylus_blog_author',
            __('This author no longer exists.'),
            (bool)$register
        );
    }
}
