<?php
/**
 * SMCstylus_Blog – Plugin: a post's products ordered by their position.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Plugin\Catalog;

use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Framework\App\RequestInterface;

/**
 * The products tab of a post orders by `position`, a column of the post's
 * product link that the catalog does not know as an attribute; on that tab
 * the sort goes to the column directly.
 *
 * The direction was spliced into the SQL as given, and the grid's own action
 * was matched with a capital G that a lowercased action name never has.
 */
class AttributeSort
{
    private const ACTIONS = ['smcstylus_blog_post_products', 'smcstylus_blog_post_productsgrid'];

    /**
     * @var RequestInterface
     */
    private $request;

    public function __construct(RequestInterface $request)
    {
        $this->request = $request;
    }

    public function aroundAddAttributeToSort(Collection $products, callable $proceed, $attribute, $dir = Collection::SORT_ORDER_ASC)
    {
        if ($attribute !== 'position'
            || !in_array(strtolower((string)$this->request->getFullActionName()), self::ACTIONS, true)
        ) {
            return $proceed($attribute, $dir);
        }

        $products->getSelect()->order('position ' . (strtoupper((string)$dir) === 'DESC' ? 'DESC' : 'ASC'));

        return $products;
    }
}
