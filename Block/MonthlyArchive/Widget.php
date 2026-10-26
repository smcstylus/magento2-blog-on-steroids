<?php
/**
 * SMCstylus_Blog – Frontend block: Frontend block for Widget.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\MonthlyArchive;

use Exception;
use Magento\Framework\Exception\NoSuchEntityException;
use SMCstylus\Blog\Block\Frontend;
use SMCstylus\Blog\Helper\Data as DataHelper;

/**
 * Class Widget
 * @package SMCstylus\Blog\Block\MonthlyArchive
 */
class Widget extends Frontend
{
    /**
     * @var array
     */
    protected $_postDate;

    /**
     * @return mixed
     */
    public function isEnable()
    {
        $storeId = $this->helperData->getCurrentStoreId();

        return $this->helperData->getBlogConfig('sidebar/monthly_archive/enable_monthly', $storeId);
    }

    /**
     * @return array
     * @throws NoSuchEntityException
     */
    public function getDateArrayCount()
    {
        return array_values(array_count_values($this->getDateArray()));
    }

    /**
     * @return array
     * @throws NoSuchEntityException
     */
    public function getDateArrayUnique()
    {
        return array_values(array_unique($this->getDateArray()));
    }

    /**
     * @return array
     * @throws NoSuchEntityException
     */
    public function getDateArray()
    {
        return array_map(
            fn($postDate) => date('F Y', $this->dateTime->timestamp($postDate)),
            $this->getPostDate()
        );
    }

    /**
     * @return array
     * @throws NoSuchEntityException
     */
    protected function getPostDate()
    {
        if (!$this->_postDate) {
            $publishDates = [];

            // Iterating an empty collection is a no-op, so its size is not
            // asked for separately.
            foreach ($this->helperData->getPostList() as $post) {
                $publishDates[] = $post->getPublishDate();
            }

            $this->_postDate = $publishDates;
        }

        return $this->_postDate;
    }

    /**
     * @return int|void
     * @throws NoSuchEntityException
     */
    public function getDateCount()
    {
        $limit = $this->helperData->getBlogConfig(
            'sidebar/monthly_archive/number_records',
            $this->helperData->getCurrentStoreId()
        ) ?: 5;

        return min(count($this->getDateArrayCount()), $limit);
    }

    /**
     * @param $month
     *
     * @return string
     */
    public function getMonthlyUrl($month)
    {
        return $this->helperData->getBlogUrl($month, DataHelper::TYPE_MONTHLY);
    }

    /**
     * @return array
     * @throws Exception
     */
    public function getDateLabel()
    {
        $labels = [];

        foreach ($this->getPostDate() as $date) {
            $labels[] = $this->helperData->getDateFormat($date, true);
        }

        return array_values(array_unique($labels));
    }
}
