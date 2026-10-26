<?php
/**
 * SMCstylus_Blog – Admin block: the REST API key screen.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Apikey;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Session;
use Magento\Framework\Data\Form\FormKey;
use SMCstylus\Blog\Model\Config\Source\ApiKeyExpiry;
use SMCstylus\Blog\Model\ResourceModel\ApiKey\CollectionFactory;

/**
 * Class Index
 * @package SMCstylus\Blog\Block\Adminhtml\Apikey
 */
class Index extends Template
{
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    /**
     * @var ApiKeyExpiry
     */
    private $expiry;

    /**
     * @var Session
     */
    private $session;

    /**
     * @param Context $context
     * @param CollectionFactory $collectionFactory
     * @param ApiKeyExpiry $expiry
     * @param Session $session
     * @param array $data
     */
    public function __construct(
        Context $context,
        CollectionFactory $collectionFactory,
        ApiKeyExpiry $expiry,
        Session $session,
        array $data = []
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->expiry = $expiry;
        $this->session = $session;

        parent::__construct($context, $data);
    }

    /**
     * Every key, newest first.
     *
     * @return \SMCstylus\Blog\Model\ResourceModel\ApiKey\Collection
     */
    public function getKeys()
    {
        return $this->collectionFactory->create()->newestFirst();
    }

    /**
     * @return array
     */
    public function getExpiryOptions()
    {
        return $this->expiry->toOptionArray();
    }

    /**
     * The key that was just generated, once.
     *
     * Taken out of the session as it is read, so a reload does not show it
     * again: it is shown once by design.
     *
     * @return string|null
     */
    public function consumeFreshKey()
    {
        $key = $this->session->getData('smcstylus_blog_fresh_api_key', true);

        return $key === null || $key === '' ? null : (string)$key;
    }

    /**
     * @return string
     */
    public function getSaveUrl()
    {
        return $this->getUrl('*/*/save');
    }

    /**
     * @param int $keyId
     *
     * @return string
     */
    public function getRevokeUrl($keyId)
    {
        return $this->getUrl('*/*/revoke', ['key_id' => $keyId]);
    }

    /**
     * @param int $keyId
     *
     * @return string
     */
    public function getDeleteUrl($keyId)
    {
        return $this->getUrl('*/*/delete', ['key_id' => $keyId]);
    }

    /**
     * Whether the REST API is switched on at all.
     *
     * @return bool
     */
    public function isApiEnabled()
    {
        return $this->_scopeConfig->isSetFlag('smcblog/advanced/api_enabled');
    }

    /**
     * @return string
     */
    public function getConfigUrl()
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smcblog']);
    }

    /**
     * @return string
     */
    public function getHelpUrl()
    {
        return $this->getUrl('smcstylus_blog/help/index') . '#api';
    }

    /**
     * A stored date in the administrator's own timezone, or a dash.
     *
     * @param string|null $stored
     *
     * @return string
     */
    public function formatMoment($stored)
    {
        if (empty($stored)) {
            return '—';
        }

        return $this->formatDate($stored, \IntlDateFormatter::MEDIUM, true);
    }
}
