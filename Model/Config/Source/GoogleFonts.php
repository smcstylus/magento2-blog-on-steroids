<?php
/**
 * SMCstylus_Blog – Google Fonts Source Model.
 *
 * Provides a curated selection of Google Fonts with excellent
 * support for diacritical marks (á, ă, é, è, ü, ö, ş, ț, etc.)
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

namespace SMCstylus\Blog\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class GoogleFonts implements OptionSourceInterface
{
    /**
     * Get available Google Fonts with complete diacritical support
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => '', 'label' => __('System Default')],
            ['value' => 'Open Sans', 'label' => __('Open Sans')],
            ['value' => 'Roboto', 'label' => __('Roboto')],
            ['value' => 'Lato', 'label' => __('Lato')],
            ['value' => 'Poppins', 'label' => __('Poppins')],
            ['value' => 'Inter', 'label' => __('Inter')],
            ['value' => 'Josephin Sans', 'label' => __('Josephin Sans')],
            ['value' => 'Source Sans Pro', 'label' => __('Source Sans Pro')],
            ['value' => 'IBM Plex Sans', 'label' => __('IBM Plex Sans')],
            ['value' => 'Ubuntu', 'label' => __('Ubuntu')],
            ['value' => 'PT Sans', 'label' => __('PT Sans')],
            ['value' => 'Raleway', 'label' => __('Raleway')],
            ['value' => 'Montserrat', 'label' => __('Montserrat')],
            ['value' => 'Playfair Display', 'label' => __('Playfair Display (Serif)')],
            ['value' => 'Merriweather', 'label' => __('Merriweather (Serif)')],
        ];
    }

    /**
     * Get array of all available fonts
     *
     * @return array
     */
    public function toArray()
    {
        return [
            '' => __('System Default'),
            'Open Sans' => __('Open Sans'),
            'Roboto' => __('Roboto'),
            'Lato' => __('Lato'),
            'Poppins' => __('Poppins'),
            'Inter' => __('Inter'),
            'Josephin Sans' => __('Josephin Sans'),
            'Source Sans Pro' => __('Source Sans Pro'),
            'IBM Plex Sans' => __('IBM Plex Sans'),
            'Ubuntu' => __('Ubuntu'),
            'PT Sans' => __('PT Sans'),
            'Raleway' => __('Raleway'),
            'Montserrat' => __('Montserrat'),
            'Playfair Display' => __('Playfair Display (Serif)'),
            'Merriweather' => __('Merriweather (Serif)'),
        ];
    }
}
