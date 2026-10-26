<?php
/**
 * SMCstylus_Blog – Model: Data model for WidgetCategory.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source;

use Magento\Framework\Option\ArrayInterface;
use SMCstylus\Blog\Model\Category;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

/**
 * Class WidgetCategory
 * @package SMCstylus\Blog\Model\Config\Source
 */
class WidgetCategory implements ArrayInterface
{
    /**
     * @var CollectionFactory
     */
    private $category;

    /**
     * WidgetCategory constructor.
     *
     * @param CollectionFactory $category
     */
    public function __construct(
        CollectionFactory $category
    ) {
        $this->category = $category;
    }

    /**
     * @return array
     */
    public function toOptionArray()
    {
        $categories = $this->category->create();

        // The root is not a choice, so it is left out of the query rather than
        // skipped while iterating: the old test compared the id strictly
        // against the string '1' and would have let the root through the
        // moment the collection handed back integers.
        $categories->addFieldToFilter('category_id', ['neq' => Category::ROOT_CATEGORY_ID]);

        $options = [];

        foreach ($categories as $category) {
            $options[] = ['value' => $category->getId(), 'label' => $category->getName()];
        }

        return $options;
    }
}
