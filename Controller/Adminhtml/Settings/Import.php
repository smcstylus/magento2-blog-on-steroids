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
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\Blog\Model\Config\SettingsTransfer;

class Import extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_Blog::configuration';

    private const MAX_FILE_BYTES = 5242880;

    public function __construct(
        Context $context,
        private readonly JsonFactory $resultJsonFactory,
        private readonly SettingsTransfer $settingsTransfer
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $result = $this->resultJsonFactory->create();
        try {
            if (!$this->getRequest()->isPost()) {
                throw new LocalizedException(__('A POST request is required.'));
            }

            $file = $this->getRequest()->getFiles('settings_file');
            if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new LocalizedException(__('Select a valid JSON export file.'));
            }
            $temporaryFile = (string)($file['tmp_name'] ?? '');
            if ($temporaryFile === '' || !is_readable($temporaryFile) || filesize($temporaryFile) > self::MAX_FILE_BYTES) {
                throw new LocalizedException(__('The settings export file is invalid or too large.'));
            }

            $payload = json_decode((string)file_get_contents($temporaryFile), true, 512, JSON_THROW_ON_ERROR);
            $count = $this->settingsTransfer->import($payload);

            return $result->setData(['success' => true, 'message' => (string)__('Imported %1 Blog setting(s).', $count)]);
        } catch (\Throwable $exception) {
            return $result->setData(['success' => false, 'message' => (string)__($exception->getMessage())]);
        }
    }
}
