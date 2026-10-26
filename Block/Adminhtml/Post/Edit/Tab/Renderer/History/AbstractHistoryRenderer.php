<?php
/**
 * SMCstylus_Blog – Block: shared base for the post history renderers.
 *
 * A post revision stores its relationships as ids, so the history grid has to
 * turn them back into names before showing them. Each renderer held its own
 * copy of the same three moves: read the column's value for this row, resolve
 * it through the blog factory for that record type, and put the readable form
 * back before handing off to Magento.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History;

use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\Text;
use Magento\Framework\DataObject;
use SMCstylus\Blog\Helper\Data;

/**
 * Class AbstractHistoryRenderer
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer\History
 */
abstract class AbstractHistoryRenderer extends Text
{
    /**
     * @var Data
     */
    protected $_helperData;

    /**
     * AbstractHistoryRenderer constructor.
     *
     * @param Context $context
     * @param Data $_helperData
     * @param array $data
     */
    public function __construct(
        Context $context,
        Data $_helperData,
        array $data = []
    ) {
        parent::__construct($context, $data);

        $this->_helperData = $_helperData;
    }

    /**
     * This row's value for the column being rendered.
     *
     * @param DataObject $row
     *
     * @return mixed
     */
    protected function columnValue(DataObject $row)
    {
        return $row->getData($this->getColumn()->getIndex());
    }

    /**
     * Puts the readable form back where the column will find it.
     *
     * @param DataObject $row
     * @param mixed $text
     *
     * @return void
     */
    protected function replaceColumnValue(DataObject $row, $text)
    {
        $row->setData($this->getColumn()->getIndex(), $text);
    }

    /**
     * One blog record of the given type.
     *
     * @param string $type
     * @param mixed $recordId
     *
     * @return mixed
     */
    protected function loadRecord(string $type, $recordId)
    {
        return $this->_helperData->getFactoryByType($type)->create()->load($recordId);
    }
}
