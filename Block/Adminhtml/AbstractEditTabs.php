<?php
/**
 * SMCstylus_Blog – Block: shared base for the admin edit tab strips.
 *
 * Every blog record is edited behind a tab strip that needs the same three
 * things said about it: an element id, where its content is written, and a
 * title. Five blocks each spelled that out; this base says it once and asks
 * the subclass only for the parts that differ.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml;

use Magento\Backend\Block\Widget\Tabs;

/**
 * Class AbstractEditTabs
 * @package SMCstylus\Blog\Block\Adminhtml
 */
abstract class AbstractEditTabs extends Tabs
{
    /**
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();

        $this->setId($this->tabsElementId());
        $this->setDestElementId($this->tabsDestinationElementId());
        $this->setTitle($this->tabsTitle());
    }

    /**
     * This tab strip's own element id.
     *
     * @return string
     */
    abstract protected function tabsElementId(): string;

    /**
     * What the tab strip is called.
     *
     * @return mixed
     */
    abstract protected function tabsTitle();

    /**
     * Where the active tab's content is written. Nearly every screen writes
     * into the edit form itself; the category screen has its own container.
     *
     * @return string
     */
    protected function tabsDestinationElementId(): string
    {
        return 'edit_form';
    }
}
