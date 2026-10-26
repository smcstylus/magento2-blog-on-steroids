<?php
/**
 * SMCstylus_Blog – Frontend block: Adminhtml block for Tag.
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
use SMCstylus\Blog\Model\ResourceModel\Tag\Collection;
use SMCstylus\Blog\Model\ResourceModel\Tag\CollectionFactory as BlogTagCollectionFactory;

/**
 * Class Tag
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer
 */
class Tag extends AbstractTermMultiselect
{
    use StoreAwareTerms;




    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Tag constructor.
     *
     * @param Factory $factoryElement
     * @param CollectionFactory $factoryCollection
     * @param Escaper $escaper
     * @param BlogTagCollectionFactory $collectionFactory
     * @param AuthorizationInterface $authorization
     * @param UrlInterface $urlBuilder
     * @param array $data
     */
    public function __construct(
        Factory $factoryElement,
        CollectionFactory $factoryCollection,
        Escaper $escaper,
        BlogTagCollectionFactory $collectionFactory,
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
    public function getTagsCollection()
    {
        /* @var $collection Collection */
        $collection = $this->collectionFactory->create()
            ->setOrder('name', 'ASC');
        
        $tagById = [];
        foreach ($collection as $tag) {
            $tagById[] = [
                'value'     => $tag->getId(),
                'is_active' => 1,
                'label'     => $tag->getName(),
                // What the picker needs to narrow itself down to one store
                // view, and how to read when the store is ambiguous.
                'stores'      => $this->termStoreIds($tag->getData('store_ids')),
                'label_store' => $tag->getName() . $this->termStoreSuffix($this->termStoreIds($tag->getData('store_ids')))
            ];
        }

        return $tagById;
    }


    protected function termOptions(): array
    {
        return $this->getTagsCollection();
    }

    /**
     * @inheritdoc
     */

    /**
     * @return string
     */
    protected function termSlug(): string
    {
        return 'tag';
    }

    /**
     * @return string
     */
    protected function termPlural(): string
    {
        return 'tags';
    }

    protected function getStoreManagerForTerms(): StoreManagerInterface
    {
        return $this->storeManager;
    }
}
