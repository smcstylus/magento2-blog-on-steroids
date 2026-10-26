<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Validate.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Import;

use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use SMCstylus\Blog\Helper\Data as BlogHelper;

/**
 * Class Validate
 * @package SMCstylus\Blog\Controller\Adminhtml\Import
 */
class Validate extends Action
{
    /**
     * Without it, any admin user could reach this, blog rights or not.
     */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::import';

    /**
     * @var BlogHelper
     */
    public $blogHelper;

    /**
     * Validate constructor.
     *
     * @param Context $context
     * @param BlogHelper $blogHelper
     */
    public function __construct(
        Context $context,
        BlogHelper $blogHelper
    ) {
        $this->blogHelper = $blogHelper;

        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|ResultInterface
     */
    public function execute()
    {
        $data = $this->getRequest()->getParams();
        $answer = ['import_name' => $data['import_name'] ?? '', 'status' => 'false'];

        // phpcs:disable Magento2.Functions.DiscouragedFunction
        try {
            $connection = mysqli_connect(
                (string)($data['host'] ?? ''),
                (string)($data['user_name'] ?? ''),
                (string)($data['password'] ?? ''),
                (string)($data['database'] ?? '')
            );
            mysqli_close($connection);

            // Kept for the Import request that follows, which reads it once
            // and clears it - it carries the other database's password.
            $this->_getSession()->setData('smcstylus_blog_import_data', $data);
            $answer['status'] = 'ok';
        } catch (Exception $cannotConnect) {
            // A wrong host, user or password; the status says so.
        }

        return $this->getResponse()->representJson(BlogHelper::jsonEncode($answer));
    }
}
