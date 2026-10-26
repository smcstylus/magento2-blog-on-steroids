<?php
/**
 * SMCstylus_Blog – Controller: shared base for the admin entity controllers.
 *
 * Each blog entity used to carry its own near-identical base controller:
 * inject the entity factory and the registry, then read an id from the request,
 * load the record, complain if it has gone, and register it for the blocks to
 * pick up. This base owns the registry wiring and that load-or-complain step,
 * so each entity's base is left with only what makes it that entity - its
 * factory, its registry key and its wording.
 *
 * Registry keys are deliberately passed in rather than derived: they are part
 * of the contract the view layer reads, and they are not uniform (categories
 * register under `category`, everything else under `smcstylus_blog_*`).
 *
 *  • ACL-protected admin operations - each base declares its ADMIN_RESOURCE
 *  • Ids are cast by the caller that knows the expected shape
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;

/**
 * Class AbstractEntityAction
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
abstract class AbstractEntityAction extends Action
{
    /**
     * Core registry
     *
     * @var Registry
     */
    public $coreRegistry;

    /**
     * AbstractEntityAction constructor.
     *
     * @param Context $context
     * @param Registry $coreRegistry
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry
    ) {
        parent::__construct($context);

        $this->coreRegistry = $coreRegistry;
    }

    /**
     * Builds the entity, loading it when an id was given.
     *
     * A falsy id yields a blank record, which is how the new/duplicate screens
     * get an empty form. An id that matches nothing is reported and refused, so
     * callers must treat `false` as "stop here".
     *
     * @param object $factory the entity's generated model factory
     * @param mixed $id as the caller read it from the request
     * @param string $registryKey the key the view layer reads this record from
     * @param mixed $missingMessage Phrase shown when the id matches nothing
     * @param bool $register
     *
     * @return mixed the entity, or false when the id matched nothing
     */
    protected function loadEntity(
        object $factory,
        $id,
        string $registryKey,
        $missingMessage,
        bool $register = false
    ) {
        $entity = $factory->create();

        if ($id) {
            $entity->load($id);
            if (!$entity->getId()) {
                $this->messageManager->addErrorMessage($missingMessage);

                return false;
            }
        }

        if ($register) {
            $this->coreRegistry->register($registryKey, $entity);
        }

        return $entity;
    }
}
