<?php
/**
 * SMCstylus_Blog – Admin: shared ground for the API key actions.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Apikey;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use SMCstylus\Blog\Model\ApiKeyFactory;

/**
 * Class AbstractApikey
 * @package SMCstylus\Blog\Controller\Adminhtml\Apikey
 */
abstract class AbstractApikey extends Action
{
    /**
     * @see etc/acl.xml
     */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::apikey';

    /**
     * @var ApiKeyFactory
     */
    protected $apiKeyFactory;

    /**
     * @param Context $context
     * @param ApiKeyFactory $apiKeyFactory
     */
    public function __construct(
        Context $context,
        ApiKeyFactory $apiKeyFactory
    ) {
        $this->apiKeyFactory = $apiKeyFactory;

        parent::__construct($context);
    }

    /**
     * Back to the list.
     *
     * @return Redirect
     */
    protected function backToList()
    {
        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }

    /**
     * The key named by the request, or null when there is none.
     *
     * @return \SMCstylus\Blog\Model\ApiKey|null
     */
    protected function loadRequestedKey()
    {
        $keyId = (int)$this->getRequest()->getParam('key_id');

        if (!$keyId) {
            $this->messageManager->addErrorMessage(__('No key was named.'));

            return null;
        }

        $key = $this->apiKeyFactory->create()->load($keyId);

        if (!$key->getId()) {
            $this->messageManager->addErrorMessage(__('That key no longer exists.'));

            return null;
        }

        return $key;
    }
}
