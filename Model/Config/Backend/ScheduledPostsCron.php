<?php
/**
 * SMCstylus_Blog – the switch that schedules the scheduled-posts job.
 *
 * Magento runs a job whose crontab entry reads its schedule from a config
 * path only while that path holds an expression. Turning the setting on
 * writes one; turning it off empties it, and Magento then neither schedules
 * the job nor keeps runs already queued for it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\App\Config\ValueFactory;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

class ScheduledPostsCron extends Value
{
    public const CRON_PATH = 'crontab/default/jobs/smcblog_scheduled_posts/schedule/cron_expr';
    public const CRON_EXPR = '*/5 * * * *';

    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly ValueFactory $valueFactory,
        AbstractResource $resource = null,
        AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    public function afterSave()
    {
        $this->valueFactory->create()
            ->load(self::CRON_PATH, 'path')
            ->setValue($this->getValue() ? self::CRON_EXPR : '')
            ->setPath(self::CRON_PATH)
            ->save();

        return parent::afterSave();
    }
}
