<?php
/**
 * SMCstylus_Blog – UI Component: UI component for CommentContent.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Ui\Component\Listing\Columns;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Framework\Escaper;

/**
 * Class CommentContent
 * @package SMCstylus\Blog\Ui\Component\Listing\Columns
 */
class CommentContent extends Column
{
    /** How much of a comment the grid shows. */
    private const PREVIEW_LENGTH = 150;

    /**
     * @var Escaper
     */
    protected $escaper;

    /**
     * CommentContent constructor.
     *
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param Escaper $escaper
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        Escaper $escaper,
        array $components = [],
        array $data = []
    ) {
        $this->escaper = $escaper;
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

        foreach ($dataSource['data']['items'] ?? [] as $index => $item) {
            if (!isset($item[$column])) {
                continue;
            }

            // Shortened as text, then escaped. It was escaped first and then
            // measured in bytes but cut in characters, so a Romanian comment
            // was shortened early and an entity could be cut in half.
            $text = html_entity_decode((string)($item['content'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (mb_strlen($text, 'UTF-8') > self::PREVIEW_LENGTH) {
                $text = rtrim(mb_substr($text, 0, self::PREVIEW_LENGTH, 'UTF-8')) . '…';
            }

            $dataSource['data']['items'][$index][$column] = '<span>' . $this->escaper->escapeHtml($text) . '</span>';
        }

        return $dataSource;
    }
}
