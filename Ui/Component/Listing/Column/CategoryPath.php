<?php
/**
 * SMCstylus_Blog – Grid column: category parent path breadcrumb.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

class CategoryPath extends Column
{
    /**
     * @var CollectionFactory
     */
    protected $collectionFactory;

    /**
     * @var array|null
     */
    protected $names;

    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        CollectionFactory $collectionFactory,
        array $components = [],
        array $data = []
    ) {
        $this->collectionFactory = $collectionFactory;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource)
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }
        $names = $this->getNames();
        $field = $this->getData('name');
        foreach ($dataSource['data']['items'] as &$item) {
            $ids = explode('/', (string)($item['path'] ?? ''));
            array_pop($ids);   // self
            array_shift($ids); // root
            $parts = [];
            foreach ($ids as $id) {
                $parts[] = $names[(int)$id] ?? ('#' . $id);
            }
            $item[$field] = $parts ? implode(' / ', $parts) : '—';
        }
        return $dataSource;
    }

    /**
     * @return array category_id => name
     */
    protected function getNames()
    {
        if ($this->names === null) {
            // ponytail: loads all category names once per grid render; fine at admin-grid scale
            $collection = $this->collectionFactory->create();
            $this->names = [];
            foreach ($collection->getData() as $row) {
                $this->names[(int)$row['category_id']] = $row['name'];
            }
        }
        return $this->names;
    }
}
