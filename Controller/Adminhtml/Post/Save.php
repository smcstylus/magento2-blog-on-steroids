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

namespace SMCstylus\Blog\Controller\Adminhtml\Post;

use Exception;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Helper\Js;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use SMCstylus\Blog\Controller\Adminhtml\Post;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Helper\Image;
use SMCstylus\Blog\Model\Post as PostModel;
use SMCstylus\Blog\Model\PostFactory;
use SMCstylus\Blog\Model\PostHistory;
use SMCstylus\Blog\Model\PostHistoryFactory;
use RuntimeException;

/**
 * Class Save
 * @package SMCstylus\Blog\Controller\Adminhtml\Post
 */
class Save extends Post
{
    /**
     * Recent revisions kept per post when nothing is configured. The original
     * revision is always kept on top of these.
     */
    const DEFAULT_HISTORY_LIMIT = 10;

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
    protected $timezone;

    /**
     * Save constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param PostFactory $postFactory
     * @param Js $jsHelper
     * @param Image $imageHelper
     * @param Data $helperData
     * @param PostHistoryFactory $postHistory
     * @param DateTime $date
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        Context $context,
        Registry $registry,
        PostFactory $postFactory,
        Js $jsHelper,
        Image $imageHelper,
        Data $helperData,
        PostHistoryFactory $postHistory,
        DateTime $date,
        TimezoneInterface $timezone
    ) {
        parent::__construct($postFactory, $registry, $context);

        $this->jsHelper     = $jsHelper;
        $this->_helperData  = $helperData;
        $this->_postHistory = $postHistory;
        $this->imageHelper  = $imageHelper;
        $this->date         = $date;
        $this->timezone     = $timezone;
    }

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     * @throws LocalizedException
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();

        if ($data = $this->getRequest()->getPost('post')) {
            /** @var PostModel $post */
            $post = $this->initPost(false, true);

            $this->prepareData($post, $data);
            try {
                $post->save();
                $this->_eventManager->dispatch(
                    'smcstylus_blog_post_prepare_save',
                    ['post' => $post, 'request' => $this->getRequest()]
                );
                $this->messageManager->addSuccessMessage(__('The post has been saved.'));
                
                $this->addHistory($post);

                $this->_getSession()->setData('smcstylus_blog_post_data', false);

                if ($this->getRequest()->getParam('back')) {
                    $resultRedirect->setPath('smcstylus_blog/*/edit', ['id' => $post->getId(), '_current' => true]);
                } else {
                    $resultRedirect->setPath('smcstylus_blog/*/');
                }

                return $resultRedirect;
            } catch (RuntimeException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (Exception $e) {
                $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the Post.'));
            }

            $this->_getSession()->setData('smcstylus_blog_post_data', $data);

            $resultRedirect->setPath('smcstylus_blog/*/edit', ['id' => $post->getId(), '_current' => true]);

            return $resultRedirect;
        }

        $resultRedirect->setPath('smcstylus_blog/*/');

        return $resultRedirect;
    }

    /**
     * @param PostModel $post
     * @param null $action
     */
    protected function addHistory($post)
    {
        try {
            $data = $post->getData();
            unset(
                $data['is_changed_tag_list'],
                $data['is_changed_topic_list'],
                $data['is_changed_category_list'],
                $data['is_changed_product_list']
            );

            // Saving without having changed anything is not a new revision, and
            // it is not an error either - there is simply nothing to record.
            if ($this->checkHistory($data)) {
                return;
            }

            // A revision has to carry when it was taken; the history grid
            // orders and displays by it.
            if (empty($data['updated_at'])) {
                $data['updated_at'] = $this->date->date();
            }

            $history = $this->_postHistory->create();
            $history->addData($data);
            $history->save();

            $this->_postHistory->create()->trimHistory(
                (int)$post->getPostId(),
                $this->getHistoryLimit()
            );
        } catch (RuntimeException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (Exception $e) {
            $this->messageManager->addExceptionMessage(
                $e,
                __('Something went wrong while saving the Post History.')
            );
        }
    }

    /**
     * How many recent revisions to keep for each post.
     *
     * A blank or nonsensical configured value must not quietly switch history
     * off, which is what an empty `smcblog/general/history_limit` row did, so
     * anything that is not a positive number falls back to the shipped default.
     *
     * @return int
     */
    private function getHistoryLimit()
    {
        $configured = (int)$this->_helperData->getConfigGeneral('history_limit');

        return $configured > 0 ? $configured : self::DEFAULT_HISTORY_LIMIT;
    }

    /**
     * @param array $data
     *
     * @return DataObject|null
     */
    protected function checkHistory($data)
    {
        unset($data['updated_at']);

        $revisions = $this->_postHistory->create()->getCollection()
            ->addFieldToFilter('post_id', $data['post_id'] ?? 0)
            ->getItems();

        if (!$revisions) {
            return null;
        }

        // A revision flattens the post's relationships into single columns.
        // The keys are read defensively: this is also reachable from a context
        // where the save form has not populated every relationship.
        $data['category_ids'] = implode(',', (array)($data['categories_ids'] ?? []));
        $data['topic_ids']    = implode(',', (array)($data['topics_ids'] ?? []));
        $data['tag_ids']      = implode(',', (array)($data['tags_ids'] ?? []));
        $data['product_ids']  = Data::jsonEncode($data['products_data'] ?? []);

        foreach ($revisions as $revision) {
            if ($this->matchesRevision($revision, $data)) {
                return $revision;
            }
        }

        return null;
    }

    /**
     * Whether a stored revision already holds the values in $data, comparing
     * only the fields a revision carries.
     *
     * Values are compared as text on purpose. A revision comes back from the
     * database as strings while the post in memory holds integers, so
     * comparing them strictly reported every save as a change and filled the
     * history with identical rows.
     *
     * @param PostHistory $revision
     * @param array $data
     *
     * @return bool
     */
    private function matchesRevision($revision, array $data)
    {
        foreach ($revision->getData() as $field => $stored) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $current = $data[$field];
            if (is_array($current)) {
                $current = trim(implode(',', $current), ',');
            }

            if ((string)$current !== (string)$stored) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param PostModel $post
     * @param array $data
     *
     * @return $this
     * @throws LocalizedException
     */
    protected function prepareData($post, $data = [])
    {
        $data['post_style'] = trim((string)($data['post_style'] ?? ''));
        $translationGroupId = trim((string)($data['translation_group_id'] ?? ''));
        $data['translation_group_id'] = $translationGroupId === '' ? null : (int)$translationGroupId;
        $imageAction = $this->getRequest()->getParam('image');
        $selectedImage = is_array($data['image'] ?? null)
            ? trim((string)($data['image']['selected'] ?? ''))
            : '';

        if (is_array($imageAction) && !empty($imageAction['delete'])) {
            $data['image'] = '';
        } elseif ($selectedImage !== '') {
            $data['image'] = $this->imageHelper->useMediaImage(
                $selectedImage,
                Image::TEMPLATE_MEDIA_TYPE_POST,
                $post->getImage()
            );
        } else {
            try {
                $this->imageHelper->uploadImage($data, 'image', Image::TEMPLATE_MEDIA_TYPE_POST, $post->getImage());
            } catch (Exception $exception) {
                $data['image'] = isset($data['image']['value']) ? $data['image']['value'] : '';
            }
        }

        /** Set specify field data */
        try {
            $data['publish_date'] = $this->timezone->convertConfigTimeToUtc($data['publish_date']);
        } catch (Exception $e) {
            $data['publish_date'] = $this->timezone->convertConfigTimeToUtc($this->date->date());
        }

        $data['modifier_id']    = $this->_auth->getUser()->getId();
        $data['categories_ids'] = (isset($data['categories_ids']) && $data['categories_ids']) ? explode(
            ',',
            $data['categories_ids'] ?? ''
        ) : [];
        $data['tags_ids']       = (isset($data['tags_ids']) && $data['tags_ids'])
            ? explode(',', $data['tags_ids'] ?? '') : [];
        $data['topics_ids']     = (isset($data['topics_ids']) && $data['topics_ids']) ? explode(
            ',',
            $data['topics_ids'] ?? ''
        ) : [];

        if ($post->getCreatedAt() == null) {
            $data['created_at'] = $this->date->date();
        }
        $data['updated_at'] = $this->date->date();
        $this->_helperData->handleSeoValueBeforeSave($data);

        $post->addData($data);

        if ($tags = $this->getRequest()->getPost('tags', false)) {
            $post->setTagsData(
                $this->jsHelper->decodeGridSerializedInput($tags)
            );
        }

        if ($topics = $this->getRequest()->getPost('topics', false)) {
            $post->setTopicsData(
                $this->jsHelper->decodeGridSerializedInput($topics)
            );
        }

        $products = $this->getRequest()->getPost('products', false);
        $selectedProductsPositions = $this->getRequest()->getPost('selected_products_positions');

        // The sidebar panel is the source of truth: its JSON always carries
        // the full selection in its current order. The grid's serialized
        // "products" input starts over from the database every time the
        // Products tab reloads over AJAX, so it submits stale positions and
        // forgets unsaved ticks - it is only read when the panel never ran.
        if ($selectedProductsPositions) {
            $positions = json_decode($selectedProductsPositions, true);
            if (is_array($positions) && !empty($positions)) {
                $productData = [];
                foreach ($positions as $id => $position) {
                    $productData[$id] = ['position' => $position];
                }
                $post->setProductsData($productData);
            } else {
                $post->setProductsData([]);
            }
        } elseif ($products || $products === '') {
            $decodedProducts = $this->jsHelper->decodeGridSerializedInput($products);
            $productData = [];
            if (is_array($decodedProducts) && !empty($decodedProducts)) {
                foreach ($decodedProducts as $id => $value) {
                    if (is_array($value)) {
                        $productData[$id] = $value;
                    } else {
                        $parsed = [];
                        if (!empty($value)) {
                            parse_str($value, $parsed);
                        }
                        $productData[$id] = $parsed ?: ['position' => 0];
                    }
                }
                $post->setProductsData($productData);
            } else {
                $post->setProductsData([]);
            }
        } else {
            $productData = [];
            foreach ($post->getProductsPosition() as $key => $value) {
                $productData[$key] = ['position' => $value];
            }
            $post->setProductsData($productData);
        }

        return $this;
    }
}
