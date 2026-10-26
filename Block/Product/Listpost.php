<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Product;

use SMCstylus\Blog\Controller\Product\View;

/**
 * The published posts about one product, in the order of their links to it.
 */
class Listpost extends \SMCstylus\Blog\Block\Listpost
{
    /**
     * @return \Magento\Catalog\Model\Product|null
     */
    public function getProduct()
    {
        return $this->coreRegistry->registry(View::REGISTRY_KEY);
    }

    protected function getCollection()
    {
        $product = $this->getProduct();
        if (!$product) {
            return null;
        }

        $collection = $this->helperData->getPostList();
        $collection->getSelect()
            ->join(
                ['product_link' => $collection->getTable('smcstylus_blog_post_product')],
                'product_link.post_id = main_table.post_id',
                []
            )
            ->where('product_link.entity_id = ?', (int)$product->getId())
            ->order('product_link.position ASC');

        return $collection;
    }

    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        $breadcrumbs = $this->getLayout()->getBlock('breadcrumbs');
        if ($breadcrumbs && $this->getProduct()) {
            $label = $this->getHeading();
            $breadcrumbs->addCrumb('product_posts', ['label' => $label, 'title' => $label]);
        }

        return $this;
    }

    public function getHeading(): string
    {
        return (string)__('Articles about %1', (string)$this->getProduct()?->getName());
    }

    public function getBlogTitle($meta = false)
    {
        $blogTitle = parent::getBlogTitle($meta);
        if (!$this->getProduct()) {
            return $blogTitle;
        }
        if (!$meta) {
            return $this->getHeading();
        }
        $blogTitle[] = $this->getHeading();

        return $blogTitle;
    }
}
