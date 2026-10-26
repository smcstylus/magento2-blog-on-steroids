<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

namespace SMCstylus\Blog\Ui\DataProvider\Blog\Form;

use Magento\Framework\UrlInterface;
use SMCstylus\Blog\Model\ResourceModel\Category\CollectionFactory;

/**
 * The new-category modal, which also tells the editor where the full
 * category tree can be managed.
 */
class NewCategoryDataProvider extends NewTermDataProvider
{
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly UrlInterface $urlBuilder,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $collectionFactory, $meta, $data);
    }

    /**
     * Adds the notice to whatever meta the form already declares, rather
     * than replacing it all as the catalog original this came from did.
     */
    public function getMeta()
    {
        return array_replace_recursive(parent::getMeta(), [
            'data' => ['children' => ['parent' => ['notice' => __(
                'If there are no custom parent categories, please use the default parent category. You can reassign the category at any time in <a href="%1" target="_blank">Blogs &gt; Categories</a>.',
                $this->urlBuilder->getUrl('smcstylus_blog/category')
            )]]],
        ]);
    }
}
