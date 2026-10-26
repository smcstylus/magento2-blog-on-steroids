<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Save.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Author;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use SMCstylus\Blog\Controller\Adminhtml\Author;
use SMCstylus\Blog\Helper\Image;
use SMCstylus\Blog\Model\AuthorFactory;

/**
 * Class Save
 * @package SMCstylus\Blog\Controller\Adminhtml\Author
 */
class Save extends Author
{
    use \SMCstylus\Blog\Controller\Adminhtml\SavesFromAdmin;

    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $customerRepository;

    /**
     * Save constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param AuthorFactory $authorFactory
     * @param CustomerRepositoryInterface $customerRepository
     * @param Image $imageHelper
     */
    public function __construct(
        Context $context,
        Registry $registry,
        AuthorFactory $authorFactory,
        CustomerRepositoryInterface $customerRepository,
        Image $imageHelper
    ) {
        parent::__construct($context, $registry, $authorFactory);

        $this->imageHelper        = $imageHelper;
        $this->customerRepository = $customerRepository;
    }

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        $data = $this->getRequest()->getPost('author');

        if (!$data) {
            return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/*/');
        }

        $author = $this->initAuthor();
        $this->prepareData($author, $data);

        return $this->saveFromForm($author, $data, 'author', __('The Author has been saved.'), __('Something went wrong while saving the Author.'));
    }

    /**
     * @param $author
     * @param $data
     *
     * @return $this
     */
    public function prepareData($author, $data)
    {
        $imageAction = $this->getRequest()->getParam('image');

        if (is_array($imageAction) && !empty($imageAction['delete'])) {
            $data['image'] = '';
        } elseif (!$imageAction) {
            try {
                $this->imageHelper->uploadImage($data, 'image', Image::TEMPLATE_MEDIA_TYPE_AUTH, $author->getImage());
            } catch (Exception $noUpload) {
                $data['image'] = $data['image']['value'] ?? '';
            }
        }

        if (!$data) {
            return $this;
        }

        // An author tied to a customer takes the customer's address, so the
        // two cannot drift apart. A customer that no longer exists leaves it blank.
        if (!empty($data['customer_id'])) {
            try {
                $data['email'] = $this->customerRepository->getById($data['customer_id'])->getEmail();
            } catch (Exception $noCustomer) {
                $data['email'] = '';
            }
        }

        $author->addData($data);

        return $this;
    }
}
