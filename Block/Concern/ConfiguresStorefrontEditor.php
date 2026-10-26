<?php
/**
 * SMCstylus_Blog – what the storefront editor script is told.
 *
 * The author signup form and the author's post form both start a WYSIWYG
 * editor through `js/get-editor`, which picks its setup from two values. The
 * two blocks each computed them.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Concern;

trait ConfiguresStorefrontEditor
{
    /**
     * 4 for the TinyMCE 4 adapter, 3 for any other. The configured value is
     * a module path; its last segment names the adapter.
     */
    public function getVersion()
    {
        $adapter = (string)$this->helperData->getConfigValue('cms/wysiwyg/editor');

        return basename(str_replace('\\', '/', $adapter)) === 'tinymce4Adapter' ? 4 : 3;
    }

    /**
     * '' from Magento 2.4 on, '4' before it.
     */
    public function getMagentoVersion()
    {
        return $this->helperData->versionCompare('2.4.0', '>=') ? '' : '4';
    }
}
