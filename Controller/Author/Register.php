<?php
/**
 * SMCstylus_Blog – Controller: Frontend controller for Register.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Author;

use Exception;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\Blog\Helper\Data as HelperData;
use SMCstylus\Blog\Helper\Image;
use SMCstylus\Blog\Model\AuthorFactory;

/**
 * Class View
 * @package SMCstylus\Blog\Controller\Author
 */
class Register extends Action
{
    /**
     * @var PageFactory
     */
    public $resultPageFactory;

    /**
     * @var ForwardFactory
     */
    protected $resultForwardFactory;

    /**
     * @var HelperData
     */
    protected $_helperBlog;

    /**
     * @var Session
     */
    protected $customerSession;

    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * @var AuthorFactory
     */
    protected $author;

    /**
     * View constructor.
     *
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param ForwardFactory $resultForwardFactory
     * @param Session $customerSession
     * @param Image $imageHelper
     * @param AuthorFactory $authorFactory
     * @param HelperData $helperData
     */
    /**
     * @var FormKeyValidator
     */
    protected $formKeyValidator;

    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        ForwardFactory $resultForwardFactory,
        Session $customerSession,
        Image $imageHelper,
        AuthorFactory $authorFactory,
        HelperData $helperData,
        FormKeyValidator $formKeyValidator
    ) {
        $this->_helperBlog          = $helperData;
        $this->resultPageFactory    = $resultPageFactory;
        $this->resultForwardFactory = $resultForwardFactory;
        $this->customerSession      = $customerSession;
        $this->imageHelper          = $imageHelper;
        $this->author               = $authorFactory;
        $this->formKeyValidator     = $formKeyValidator;

        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();

        // A GET skipped the form key, so a link could sign the visitor up as an
        // author or rewrite their profile.
        if (!$this->getRequest()->isPost() || !$this->formKeyValidator->validate($this->getRequest())) {
            $this->messageManager->addErrorMessage(__('Invalid form key. Please refresh the page.'));
            return $resultRedirect->setPath('smcstylus_blog/author/signup');
        }

        $allowedFields = [
            'name', 'url_key', 'short_description', 'image', 'facebook_link',
            'twitter_link', 'instagram_link',
        ];
        $data = array_intersect_key(
            $this->getRequest()->getParams(),
            array_flip($allowedFields)
        );
        $this->_helperBlog->setCustomerContextId();

        // Customers who may not be authors may not touch an author record either.
        if (!$this->_helperBlog->isEnabledAuthor() || !$this->_helperBlog->getConfigGeneral('customer_approve')) {
            $resultRedirect->setPath('customer/account');

            return $resultRedirect;
        }

        if ($data) {
            if ($this->_helperBlog->isAuthor()) {
                $data   = $this->prepareData($data);
                $author = $this->author->create()->addData($data);
                $notify = __('Register Successful');
            } else {
                $author = $this->_helperBlog->getCurrentAuthor();
                $data   = $this->prepareData($data, $author);
                $author->addData($data);
                $notify = __('Author Edited Successful');
            }

            try {
                $author->save();
                $resultRedirect->setPath('smcstylus_blog/*/information');
                $this->messageManager->addSuccessMessage($notify);
            } catch (Exception $e) {
                $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the Author.'));
                $resultRedirect->setPath('smcstylus_blog/*/signup');
            }
        }

        return $resultRedirect;
    }

    /**
     * @param $data
     * @param null $author
     *
     * @return mixed
     */
    public function prepareData($data, $author = null)
    {
        if ($author) {
            // Someone editing their own profile does not get to approve it.
            unset($data['status']);
        } else {
            // Set, never taken from the request: whoever is signed in owns the
            // profile, and approval is the store's decision.
            $data['customer_id'] = $this->customerSession->getId();
            $data['type'] = '1';
            $data['status'] = $this->_helperBlog->getConfigGeneral('auto_approve');
        }

        // The form need not send a file at all; reading `['image']['size']`
        // off a missing upload raised a notice on every save without one.
        $upload = $this->getRequest()->getFiles('image');

        if (is_array($upload) && (int)($upload['size'] ?? 0) > 0) {
            try {
                $this->imageHelper->uploadImage($data, 'image', Image::TEMPLATE_MEDIA_TYPE_AUTH);
            } catch (Exception $noUpload) {
                $data['image'] = $data['image']['value'] ?? '';
            }
        }

        if (isset($data['image']['delete'])) {
            $data['image'] = '';
        }

        return $data;
    }
}
