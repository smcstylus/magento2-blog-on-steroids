<?php
/**
 * SMCstylus_Blog – Controller: shared admin page assembly.
 *
 * Every admin screen that renders a form ends the same way: make a page, mark
 * which menu entry is active, set the section title and prepend the title of
 * the record being looked at. Eight controllers carried their own copy of that,
 * and because they hang off three different base classes - the entity bases,
 * the post-history base and Magento's own Action - no single parent could own
 * it. A trait composes across all three.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml;

use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

/**
 * Trait BuildsAdminPage
 * @package SMCstylus\Blog\Controller\Adminhtml
 */
trait BuildsAdminPage
{
    /**
     * Page Factory
     *
     * @var PageFactory
     */
    public $resultPageFactory;

    /**
     * The admin page for this screen.
     *
     * A null section title leaves the configured title alone, which is what the
     * screens that only want the record's own name rely on.
     *
     * @param string $activeMenu
     * @param mixed $sectionTitle Phrase, string, or null to leave it
     * @param mixed $recordTitle Phrase, string, or null to prepend nothing
     *
     * @return Page
     */
    protected function adminPage(string $activeMenu, $sectionTitle = null, $recordTitle = null): Page
    {
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu($activeMenu);

        if ($sectionTitle !== null) {
            $page->getConfig()->getTitle()->set($sectionTitle);
        }

        if ($recordTitle !== null) {
            $page->getConfig()->getTitle()->prepend($recordTitle);
        }

        return $page;
    }

    /**
     * Where a screen goes when the record it was asked for is not there. The
     * record loader has already explained why, so this only moves the request.
     *
     * @return Redirect
     */
    protected function missingRecordRedirect(): Redirect
    {
        return $this->resultRedirectFactory->create()->setPath('*');
    }
}
