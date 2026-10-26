<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Topic.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Data\Form\Element\CollectionFactory;
use Magento\Framework\Data\Form\Element\Factory;
use Magento\Framework\Data\Form\Element\Multiselect;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\Blog\Model\ResourceModel\Topic\Collection;
use SMCstylus\Blog\Model\ResourceModel\Topic\CollectionFactory as BlogTopicCollectionFactory;

/**
 * Class Topic
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer
 */
class Topic extends AbstractTermMultiselect
{
    use StoreAwareTerms;




    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Topic constructor.
     *
     * @param Factory $factoryElement
     * @param CollectionFactory $factoryCollection
     * @param Escaper $escaper
     * @param BlogTopicCollectionFactory $collectionFactory
     * @param AuthorizationInterface $authorization
     * @param UrlInterface $urlBuilder
     * @param array $data
     */
    public function __construct(
        Factory $factoryElement,
        CollectionFactory $factoryCollection,
        Escaper $escaper,
        BlogTopicCollectionFactory $collectionFactory,
        AuthorizationInterface $authorization,
        UrlInterface $urlBuilder,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->authorization = $authorization;
        $this->_urlBuilder = $urlBuilder;
        $this->storeManager = $storeManager;

        parent::__construct($factoryElement, $factoryCollection, $escaper, $data);
    }


    /**
     * @return mixed
     */
    public function getTopicsCollection()
    {
        /* @var $collection Collection */
        $collection = $this->collectionFactory->create()
            ->setOrder('name', 'ASC');
        $topicById = [];
        foreach ($collection as $topic) {
            $topicById[] = [
                'value'     => $topic->getId(),
                'is_active' => 1,
                'label'     => $topic->getName(),
                // What the picker needs to narrow itself down to one store
                // view, and how to read when the store is ambiguous.
                'stores'      => $this->termStoreIds($topic->getData('store_ids')),
                'label_store' => $topic->getName() . $this->termStoreSuffix($this->termStoreIds($topic->getData('store_ids')))
            ];
        }

        return $topicById;
    }


    protected function termOptions(): array
    {
        return $this->getTopicsCollection();
    }

    /**
     * @inheritdoc
     */

    /**
     * @return string
     */
    protected function termSlug(): string
    {
        return 'topic';
    }

    /**
     * @return string
     */
    protected function termPlural(): string
    {
        return 'topics';
    }

    protected function getStoreManagerForTerms(): StoreManagerInterface
    {
        return $this->storeManager;
    }
}
