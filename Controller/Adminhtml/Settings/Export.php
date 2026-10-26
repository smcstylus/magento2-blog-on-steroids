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

namespace SMCstylus\Blog\Controller\Adminhtml\Settings;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use SMCstylus\Blog\Model\Config\SettingsTransfer;

class Export extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_Blog::configuration';

    public function __construct(
        Context $context,
        private readonly FileFactory $fileFactory,
        private readonly SettingsTransfer $settingsTransfer
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $json = json_encode($this->settingsTransfer->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $this->fileFactory->create(
            'smcblog-settings-' . gmdate('Ymd-His') . '.json',
            $json,
            DirectoryList::VAR_DIR,
            'application/json'
        );
    }
}
