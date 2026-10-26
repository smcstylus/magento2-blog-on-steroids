<?php
/**
 * SMCstylus_Blog – Helper: Helper class for Image.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Helper;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\File\Uploader;
use Magento\Framework\UrlInterface;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Filesystem;
use Magento\Framework\Image\AdapterFactory;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Helper\Media;
use SMCstylus\MainCore\Model\Image\CachedResizer;

/**
 * Class Image
 * @package SMCstylus\Blog\Helper
 */
class Image extends Media
{
    const TEMPLATE_MEDIA_PATH = 'smcstylus/blog';
    const TEMPLATE_MEDIA_TYPE_AUTH = 'auth';
    const TEMPLATE_MEDIA_TYPE_POST = 'post';

    public function __construct(
        Context $context,
        ObjectManagerInterface $objectManager,
        StoreManagerInterface $storeManager,
        Filesystem $filesystem,
        AdapterFactory $imageFactory,
        private readonly CachedResizer $cachedResizer
    ) {
        parent::__construct($context, $objectManager, $storeManager, $filesystem, $imageFactory);
    }

    /**
     * Upload image from $_FILES, set result into $data[$field], fall back to $currentImage on failure.
     *
     * @param array  $data         POST data array (passed by reference)
     * @param string $field        Field name in $data (e.g. 'image')
     * @param string $type         Media sub-directory (e.g. 'post')
     * @param string $currentImage Current image path (used as fallback)
     * @return void
     */
    public function uploadImage(array &$data, string $field, string $type, ?string $currentImage = ''): void
    {
        if (isset($_FILES[$field]['name']) && $_FILES[$field]['name'] !== '') {
            try {
                $uploader = $this->objectManager->create(
                    \Magento\MediaStorage\Model\File\Uploader::class,
                    ['fileId' => $field]
                );
                $uploader->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png', 'webp']);
                $uploader->setAllowRenameFiles(true);
                $uploader->setFilesDispersion(true);

                $mediaDir = $this->objectManager->get(\Magento\Framework\Filesystem::class)
                    ->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
                $destPath = $mediaDir->getAbsolutePath(static::TEMPLATE_MEDIA_PATH . '/' . $type);

                $result = $uploader->save($destPath);
                $data[$field] = static::TEMPLATE_MEDIA_PATH . '/' . $type
                    . '/' . ltrim((string)($result['file'] ?? ''), '/');
            } catch (\Exception $e) {
                $data[$field] = $currentImage ?? '';
            }
        } else {
            $data[$field] = $currentImage ?? '';
        }
    }

    /**
     * Copy an image selected in Magento's media browser into this module's
     * media directory and return the path stored on the post.
     */
    public function useMediaImage(string $value, string $type, ?string $currentImage = ''): string
    {
        if (preg_match('/^\{\{media\s+url=([\'\"])(.*?)\1\}\}$/i', trim($value), $matches)) {
            $value = $matches[2];
        }

        $path = parse_url($value, PHP_URL_PATH) ?: $value;
        $path = rawurldecode(str_replace('\\', '/', (string)$path));
        $path = preg_replace('#^.*?/media/#', '', $path);
        $path = preg_replace('#^/?(?:pub/)?media/#', '', (string)$path);
        $path = ltrim((string)$path, '/');

        if ($path === '' || preg_match('#(^|/)\.\.?(/|$)#', $path)) {
            return $currentImage ?? '';
        }

        $extension = strtolower((string)pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['jpg', 'jpeg', 'gif', 'png', 'webp'], true)
            || !$this->mediaDirectory->isFile($path)
        ) {
            return $currentImage ?? '';
        }

        $targetRoot = static::TEMPLATE_MEDIA_PATH . '/' . trim($type, '/');
        if (strpos($path, $targetRoot . '/') === 0) {
            return $path;
        }

        $fileName = Uploader::getCorrectFileName(basename($path));
        $dispersion = trim(Uploader::getDispersionPath($fileName), '/');
        $targetDirectory = $targetRoot . ($dispersion !== '' ? '/' . $dispersion : '');
        $this->mediaDirectory->create($targetDirectory);

        $targetPath = $targetDirectory . '/' . $fileName;
        if ($this->mediaDirectory->isExist($targetPath)) {
            $info = pathinfo($fileName);
            $index = 1;
            do {
                $candidate = $info['filename'] . '_' . $index++
                    . (isset($info['extension']) ? '.' . $info['extension'] : '');
                $targetPath = $targetDirectory . '/' . $candidate;
            } while ($this->mediaDirectory->isExist($targetPath));
        }

        $this->mediaDirectory->copyFile($path, $targetPath);

        return $targetPath;
    }

    public function getBaseMediaPath($type = null)
    {
        $mediaUrl = rtrim(
            $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA),
            '/'
        );
        $path = static::TEMPLATE_MEDIA_PATH;
        if ($type !== null) {
            $path .= '/' . $type;
        }
        return $mediaUrl . '/' . $path;
    }

    /**
     * Resize a blog image to the given dimensions and return its URL.
     * The copy is made by MainCore's CachedResizer (kept under smcstylus/blog/cache, made once).
     *
     * @param string|null $image Relative path within TEMPLATE_MEDIA_PATH/type (e.g. "b/e/belize.jpg")
     * @param string|null $size  WxH string like "400x300", "400x" or null for original
     * @param string      $type  Sub-directory: 'post' or 'auth'
     * @return string URL of the (possibly resized) image
     */
    public function resizeImage(?string $image, $size = null, $type = self::TEMPLATE_MEDIA_TYPE_POST): string
    {
        if (!$image) {
            return '';
        }

        $image = ltrim($image, '/');

        // Remove any TEMPLATE_MEDIA_PATH or type prefix if it's already included
        // Handle: smcstylus/blog/post/4/i/4idei_265.jpg or smcstylus/blog/post/4/i/... or just 4/i/...
        $fullPath = static::TEMPLATE_MEDIA_PATH . '/' . $type . '/';
        if (strpos($image, $fullPath) === 0) {
            $image = substr($image, strlen($fullPath));
        } elseif (strpos($image, static::TEMPLATE_MEDIA_PATH . '/') === 0) {
            // Also remove just TEMPLATE_MEDIA_PATH if present
            $parts = explode('/', substr($image, strlen(static::TEMPLATE_MEDIA_PATH) + 1));
            // Skip the type folder and keep only the file path
            if (isset($parts[1])) {
                $image = implode('/', array_slice($parts, 1));
            }
        }

        $baseMediaUrl = $this->getBaseMediaPath($type);
        $mediaPath    = static::TEMPLATE_MEDIA_PATH . '/' . $type . '/' . $image;

        if (!$this->mediaDirectory->isFile($mediaPath)) {
            return '';
        }

        if (!$size) {
            return $baseMediaUrl . '/' . $image;
        }

        // "400x300", "400x", "x300": a missing side is left free (the resizer never enlarges and keeps the ratio)
        $parts  = explode('x', (string)$size);
        $width  = (int)($parts[0] ?? 0);
        $height = (int)($parts[1] ?? 0);
        if ($width < 1 && $height < 1) {
            return $baseMediaUrl . '/' . $image;
        }

        // null (GIF, unreadable or oversized source, failed write): show the original, never a broken URL
        $resized = $this->cachedResizer->resize(
            $mediaPath,
            $width > 0 ? $width : CachedResizer::MAX_TARGET_SIDE,
            $height > 0 ? $height : CachedResizer::MAX_TARGET_SIDE,
            static::TEMPLATE_MEDIA_PATH . '/cache'
        );

        return $resized['url'] ?? $baseMediaUrl . '/' . $image;
    }
}
