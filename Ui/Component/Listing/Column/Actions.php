<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

namespace SMCstylus\Blog\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Class Actions
 * @package SMCstylus\GiftCard\Ui\Component\Listing\Columns
 */
class Actions extends Column
{
    /**
     * @var UrlInterface
     */
    protected $urlBuilder;

    /**
     * Constructor
     *
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        array $components = [],
        array $data = []
    ) {
        $this->urlBuilder = $urlBuilder;

        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     *
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {
        $column = $this->getData('name');
        $actions = (array)$this->getData('action_list');

        foreach ($dataSource['data']['items'] ?? [] as $index => $item) {
            foreach ($actions as $key => $action) {
                // Each action names the row field its id comes from. A row
                // without it gets no link rather than a notice and a link to
                // nothing. A loop that remapped every param and then used
                // none of them is gone.
                $idField = $action['params']['id'] ?? null;

                if ($idField === null || !isset($item[$idField])) {
                    continue;
                }

                $dataSource['data']['items'][$index][$column][$key] = [
                    'href' => $this->urlBuilder->getUrl($action['path'], ['id' => $item[$idField]]),
                    'label' => $action['label'],
                    'hidden' => false,
                ];
            }
        }

        return $dataSource;
    }
}
