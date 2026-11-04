<?php
/**
 * SMCstylus_Blog – Which library runs the blog's carousels.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Config\Source;

class CarouselLibrary extends AbstractOptionSource
{
    public const OWL = 'owl';
    public const SLIDER = 'smcstylus_slider';

    public function toArray()
    {
        return [self::OWL => __('Owl Carousel'), self::SLIDER => __('SMCstylus Slider')];
    }
}
