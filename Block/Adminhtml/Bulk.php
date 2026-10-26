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

namespace SMCstylus\Blog\Block\Adminhtml;

use Magento\Backend\Block\Widget\Form\Container;

class Bulk extends Container
{
    protected function _construct(): void
    {
        $this->_blockGroup = 'SMCstylus_Blog';
        $this->_controller = 'adminhtml_bulk';

        parent::_construct();
        $this->buttonList->remove('delete');
    }

    public function getBackUrl(): string
    {
        return $this->getUrl('*/*/index');
    }

    public function getFormActionUrl(): string
    {
        return $this->getUrl('*/*/bulk');
    }
}
