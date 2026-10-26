<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Listpost.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\MonthlyArchive;

use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;

/**
 * Class Listpost
 * @package SMCstylus\Blog\Block\MonthlyArchive
 */
class Listpost extends \SMCstylus\Blog\Block\Listpost
{
    /**
     * @return Collection|null
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    protected function getCollection()
    {
        $monthKey = $this->getMonthKey();

        return $this->helperData->getPostCollection(Data::TYPE_MONTHLY, $monthKey);
    }

    /**
     * @return mixed
     */
    protected function getMonthKey()
    {
        return $this->getRequest()->getParam('month_key');
    }

    /**
     * @return false|string
     * @throws \Exception
     */
    protected function getMonthLabel()
    {
        return $this->helperData->getDateFormat($this->getMonthKey() . '-10', true);
    }

    /**
     * @return void
     * @throws LocalizedException
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        $breadcrumbs = $this->getLayout()->getBlock('breadcrumbs');

        if (!$breadcrumbs) {
            return;
        }

        $breadcrumbs->addCrumb($this->getMonthKey(), [
            'label' => __('Monthly Archive'),
            'title' => __('Monthly Archive')
        ]);
    }

    /**
     * @param bool $meta
     *
     * @return array|false|string
     */
    public function getBlogTitle($meta = false)
    {
        $blogTitle = parent::getBlogTitle($meta);

        if (!$meta) {
            return $this->getMonthLabel();
        }

        $blogTitle[] = $this->getMonthLabel();

        return $blogTitle;
    }
}
