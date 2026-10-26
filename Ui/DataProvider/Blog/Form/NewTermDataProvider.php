<?php
/**
 * SMCstylus_Blog – the "new tag / topic / category" modals.
 *
 * The post form lets an editor create a tag, topic or category without
 * leaving it. Each of those modals had its own data provider, all three
 * copied from Magento Catalog's `NewCategoryDataProvider`, and carrying its
 * defaults: `is_active`, `include_in_menu` and a `use_config` list naming
 * `available_sort_by` and `default_sort_by`. Those are catalog-category
 * fields. Nothing in the blog reads them; they were posted with every new
 * term and thrown away.
 *
 * The one default that matters is kept: `return_session_messages_only`
 * makes the Save controller answer in json, which a modal can read, rather
 * than redirect, which it cannot follow.
 *
 * Which collection backs the form is given by the form's own xml, so one
 * class serves all three.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Ui\DataProvider\Blog\Form;

use Magento\Ui\DataProvider\AbstractDataProvider;

class NewTermDataProvider extends AbstractDataProvider
{
    /**
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param mixed $collectionFactory the tag, topic or category collection factory
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        $collectionFactory,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);

        // Needed although a new term has no row yet: the form component
        // filters its data provider by the request id whether or not one
        // was given.
        $this->collection = $collectionFactory->create();
    }

    public function getData()
    {
        return array_replace_recursive($this->data, [
            'config' => ['data' => ['return_session_messages_only' => 1]],
        ]);
    }
}
