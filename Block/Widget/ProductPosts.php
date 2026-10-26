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

namespace SMCstylus\Blog\Block\Widget;

use Magento\Framework\App\ObjectManager;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;
use SMCstylus\Blog\ViewModel\OwlCarousel;

/**
 * "Articles about this product": the published posts that list the product
 * being viewed in their Products tab, in the order of those links.
 *
 * A widget, so it goes wherever the store wants it - a product page tab,
 * under related products, any CMS block shown on a product page. Off a
 * product page there is no product, and it shows nothing.
 */
class ProductPosts extends Posts
{
    /**
     * @var string
     */
    protected $_template = 'widget/product_posts.phtml';

    /**
     * @return Collection
     */
    public function getCollection()
    {
        $collection = $this->helperData->getPostList();
        $collection->getSelect()
            ->join(
                ['product_link' => $collection->getTable('smcstylus_blog_post_product')],
                'product_link.post_id = main_table.post_id',
                []
            )
            ->where('product_link.entity_id = ?', $this->getProductId())
            ->order('product_link.position ASC');

        return $collection->setPageSize((int)$this->getData('post_count') ?: 5);
    }

    /**
     * How many published posts are about the product, all of them.
     */
    public function getTotal(): int
    {
        return (int)$this->getCollection()->getSize();
    }

    /**
     * The page listing every post about the product.
     */
    public function getShowAllUrl(): string
    {
        $product = $this->coreRegistry->registry('current_product') ?: $this->coreRegistry->registry('product');

        return $product ? $this->helperData->getBlogUrl((string)$product->getUrlKey(), 'product') : '';
    }

    /**
     * A yes/no option of the widget: 1, yes or true switch it on.
     */
    public function isOn(string $option): bool
    {
        return in_array(strtolower(trim((string)$this->getData($option))), ['1', 'yes', 'true'], true);
    }

    /**
     * One of the texts set per store view under Articles About a Product.
     */
    public function getText(string $code, string $fallback): string
    {
        // Translated, so the English default reads in the store's language; a text typed in
        // the admin has no translation and stays as typed.
        return (string)__((string)($this->helperData->getBlogConfig('product_posts/' . $code) ?: $fallback));
    }

    /**
     * How the posts show: list (titles), thumbs (titles beside a thumbnail) or carousel.
     */
    public function getDisplay(): string
    {
        $display = (string)$this->getData('display');

        return in_array($display, ['list', 'thumbs', 'carousel'], true) ? $display : 'list';
    }

    /**
     * Which Owl Carousel to load: the theme's, when the Display setting says so, or the blog's.
     */
    public function getOwlCarousel(): OwlCarousel
    {
        return ObjectManager::getInstance()->get(OwlCarousel::class);
    }

    /**
     * The product on the page, or 0 off a product page.
     */
    public function getProductId(): int
    {
        $product = $this->coreRegistry->registry('current_product') ?: $this->coreRegistry->registry('product');

        return (int)($product ? $product->getId() : 0);
    }
}
