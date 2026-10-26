<?php
/**
 * SMCstylus_Blog – Controller: an author writes or edits a post of their own.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Post;

use Exception;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use SMCstylus\Blog\Controller\Concern\ActsForCustomerAuthor;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Helper\Image;
use SMCstylus\Blog\Model\PostFactory;

/**
 * Saves the post form an approved author fills in on the storefront.
 *
 * It used to load whatever `post_id` the request named and overwrite it, for
 * any logged-in customer, and to skip the form key on a GET.
 */
class Manage extends Action
{
    use ActsForCustomerAuthor;

    /**
     * What an author may set; the rest is decided here.
     */
    private const FIELDS = [
        'name', 'short_description', 'post_content', 'url_key', 'image', 'publish_date',
        'categories_ids', 'tags_ids', 'topics_ids', 'meta_title', 'meta_description', 'meta_keywords',
        'allow_comment',
    ];

    /**
     * @var Data
     */
    private $_helperBlog;

    /**
     * @var PostFactory
     */
    private $postFactory;

    /**
     * @var DateTime
     */
    private $date;

    /**
     * @var TimezoneInterface
     */
    private $timezone;

    /**
     * @var Image
     */
    private $imageHelper;

    /**
     * @var FormKeyValidator
     */
    private $formKeyValidator;

    public function __construct(
        Context $context,
        PostFactory $postFactory,
        DateTime $date,
        Image $imageHelper,
        Data $helperData,
        TimezoneInterface $timezone,
        FormKeyValidator $formKeyValidator
    ) {
        $this->_helperBlog = $helperData;
        $this->postFactory = $postFactory;
        $this->date = $date;
        $this->imageHelper = $imageHelper;
        $this->timezone = $timezone;
        $this->formKeyValidator = $formKeyValidator;

        parent::__construct($context);
    }

    public function execute()
    {
        $request = $this->getRequest();

        if (!$request->isPost() || !$this->formKeyValidator->validate($request)) {
            return $this->answer(0, __('Invalid form key. Please refresh the page.'));
        }

        $author = $this->customerAuthor();

        if (!$author) {
            return $this->answer(0, __('Only an approved author can write posts.'));
        }

        $post = $this->postFactory->create();
        $postId = (int)$request->getParam('post_id');
        $data = array_intersect_key($request->getParams(), array_flip(self::FIELDS));

        if ($postId) {
            $post->load($postId);

            if (!$this->wrote($author, $post)) {
                return $this->answer(0, __('You can only edit your own posts.'));
            }

            $data['updated_at'] = $this->date->date();
        } else {
            $data['created_at'] = $this->date->date();
        }

        $dropImage = isset($data['image']['delete']) || ($data['image'] ?? null) === 'null';
        // Keeps the post's image unless a new file came with the form.
        $this->imageHelper->uploadImage($data, 'image', Image::TEMPLATE_MEDIA_TYPE_POST, (string)$post->getImage());
        if ($dropImage) {
            $data['image'] = '';
        }

        foreach (['categories_ids', 'tags_ids', 'topics_ids'] as $relation) {
            $data[$relation] = array_values(array_filter(array_map('intval', explode(',', (string)($data[$relation] ?? '')))));
        }

        $storeId = $this->_helperBlog->getCurrentStoreId();
        $data = array_merge($data, [
            'author_id' => $author->getId(),
            'store_ids' => $storeId,
            'enabled' => $this->_helperBlog->getConfigGeneral('auto_post') ? 1 : 0,
            'in_rss' => '0',
            'meta_robots' => '{"0":"INDEX,FOLLOW","' . $storeId . '": "INDEX,FOLLOW"}',
            'layout' => 'empty',
        ]);

        try {
            $data['publish_date'] = $this->timezone->convertConfigTimeToUtc($data['publish_date'] ?? '');
        } catch (Exception $e) {
            $data['publish_date'] = $this->timezone->convertConfigTimeToUtc($this->date->date());
        }

        try {
            $post->addData($data)->save();
        } catch (Exception $e) {
            return $this->answer(0, __('%1', $e->getMessage()));
        }

        return $this->answer(1, __('The post has been saved.'));
    }
}
