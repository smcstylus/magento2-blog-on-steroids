<?php
/**
 * SMCstylus_Blog – ImageProvider Data Provider.
 *
 * Handles image URL resolution and resizing
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Frontend\DataProvider;

use Exception;
use Magento\Framework\Exception\NoSuchEntityException;
use SMCstylus\Blog\Helper\Data as HelperData;
use SMCstylus\Blog\Helper\Image;

/**
 * Provides image-related operations
 */
class ImageProvider
{
    /**
     * @var HelperData
     */
    private HelperData $helperData;

    /**
     * @var string Default placeholder image URL
     */
    private string $defaultImageUrl = '';

    public function __construct(HelperData $helperData)
    {
        $this->helperData = $helperData;
    }

    /**
     * Set the default image URL
     *
     * @param string $url
     * @return $this
     */
    public function setDefaultImageUrl(string $url)
    {
        $this->defaultImageUrl = $url;
        return $this;
    }

    /**
     * Get media URL for an image
     *
     * @param string|null $image Relative image path
     * @param string $type Media type (post, auth, etc.)
     * @return string Full media URL
     * @throws NoSuchEntityException
     */
    public function getImageUrl(?string $image, string $type = Image::TEMPLATE_MEDIA_TYPE_POST): string
    {
        if (!$image) {
            return $this->defaultImageUrl;
        }

        try {
            return $this->helperData->getImageHelper()->resizeImage($image, null, $type)
                ?: $this->defaultImageUrl;
        } catch (Exception $e) {
            return $this->defaultImageUrl;
        }
    }

    /**
     * Resize image and return its URL
     *
     * @param string|null $image Relative image path
     * @param string|null $size Size specification (WxH, e.g. "400x300")
     * @param string $type Media type (post, auth, etc.)
     * @return string URL of the (possibly resized) image
     */
    public function resizeImage(
        ?string $image,
        ?string $size = null,
        string $type = Image::TEMPLATE_MEDIA_TYPE_POST
    ): string {
        if (!$image) {
            return $this->defaultImageUrl;
        }

        try {
            return $this->helperData->getImageHelper()->resizeImage($image, $size, $type)
                ?: $this->defaultImageUrl;
        } catch (Exception $e) {
            return $this->defaultImageUrl;
        }
    }

    /**
     * Get default placeholder image
     *
     * @return string Default image URL
     */
    public function getDefaultImageUrl(): string
    {
        return $this->defaultImageUrl;
    }
}
