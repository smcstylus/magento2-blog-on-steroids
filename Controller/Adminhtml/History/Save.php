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

namespace SMCstylus\Blog\Controller\Adminhtml\History;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Helper\Js;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use SMCstylus\Blog\Controller\Adminhtml\History;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Helper\Image;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\PostHistoryFactory;

/**
 * Class Save
 * @package SMCstylus\Blog\Controller\Adminhtml\History
 */
class Save extends History
{
    /**
     * JS helper
     *
     * @var Js
     */
    public $jsHelper;

    /**
     * @var DateTime
     */
    public $date;

    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * @var Data
     */
    protected $_helperData;

    /**
     * @var PostHistoryFactory
     */
    protected $_postHistory;

    /**
     * @var TimezoneInterface
     */
    protected $_timezone;

    /**
     * Save constructor.
     *
     * @param PostHistoryFactory $postHistoryFactory
     * @param PostFactory $postFactory
     * @param Registry $coreRegistry
     * @param DateTime $date
     * @param Js $jsHelper
     * @param Image $imageHelper
     * @param Data $helperData
     * @param TimezoneInterface $timezone
     * @param Context $context
     */
    public function __construct(
        PostHistoryFactory $postHistoryFactory,
        PostFactory $postFactory,
        Registry $coreRegistry,
        DateTime $date,
        Js $jsHelper,
        Image $imageHelper,
        Data $helperData,
        TimezoneInterface $timezone,
        Context $context
    ) {
        parent::__construct($postHistoryFactory, $postFactory, $coreRegistry, $date, $context);

        $this->jsHelper = $jsHelper;
        $this->_helperData = $helperData;
        $this->imageHelper = $imageHelper;
        $this->_timezone = $timezone;
    }

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $request = $this->getRequest();
        $data = $request->getPost('post');
        if (!$data) {
            return $this->backToRevision();
        }

        // A revision is only edited here, never created: a missing one reached
        // prepareData() as `false` and failed there.
        $history = $this->initPostHistory();
        if (!$history || !$history->getId()) {
            // A missing id loads an empty revision and says nothing itself.
            if ($history) {
                $this->messageManager->addErrorMessage(__('This History no longer exists.'));
            }

            return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/post/');
        }

        try {
            $this->prepareData($history, $data);
            $history->save();
            $this->messageManager->addSuccessMessage(__('The post history has been saved.'));

            return $this->resultRedirectFactory->create()->setPath(
                'smcstylus_blog/post/edit',
                ['id' => $history->getPostId(), '_current' => true]
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the Post.'));
        }

        return $this->backToRevision();
    }

    /**
     * The revision's own edit page, where an unsaved change can be retried.
     */
    private function backToRevision(): Redirect
    {
        $request = $this->getRequest();

        return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/*/edit', [
            'id' => $request->getParam('id'),
            'post_id' => $request->getParam('post_id'),
            'history' => true,
            '_current' => true,
        ]);
    }

    /**
     * @param $post
     * @param array $data
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function prepareData($post, $data = [])
    {
        // The image is cleared only when the form asks for it. This cleared it
        // whenever the request carried an `image` parameter at all - and the
        // form sends one back for any revision that has an image - so saving
        // a revision erased its picture. `Post\Save` already read it this way.
        $imageAction = $this->getRequest()->getParam('image');

        if (is_array($imageAction) && !empty($imageAction['delete'])) {
            $data['image'] = '';
        } else {
            try {
                $this->imageHelper->uploadImage($data, 'image', Image::TEMPLATE_MEDIA_TYPE_POST, $post->getImage());
            } catch (Exception $noUpload) {
                $data['image'] = $data['image']['value'] ?? $post->getImage() ?? '';
            }
        }

        $now = $this->date->date();
        $split = static fn($ids): array => $ids ? explode(',', (string)$ids) : [];

        $data['publish_date'] = $this->_timezone->convertConfigTimeToUtc($data['publish_date'] ?? null);
        $data['modifier_id'] = $this->_auth->getUser()->getId();
        $data['categories_ids'] = $split($data['categories_ids'] ?? null);
        $data['tags_ids'] = $split($data['tags_ids'] ?? null);
        $data['topics_ids'] = $split($data['topics_ids'] ?? null);
        $data['updated_at'] = $now;

        if ($post->getCreatedAt() === null) {
            $data['created_at'] = $now;
        }

        $post->addData($data);

        $products = $this->getRequest()->getPost('products', false);
        $post->setProductsData($products
            ? $this->jsHelper->decodeGridSerializedInput($products)
            : array_map(static fn($position) => ['position' => $position], $post->getProductsPosition()));

        return $this;
    }
}
