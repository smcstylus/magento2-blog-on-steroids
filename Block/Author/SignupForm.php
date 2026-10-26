<?php
/**
 * SMCstylus_Blog – Block: the author signup and profile form.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Author;

use SMCstylus\Blog\Block\Concern\ConfiguresStorefrontEditor;
use SMCstylus\Blog\Block\Frontend;

/**
 * Empty for a customer asking to become an author; filled, with the review
 * status, for one who is.
 */
class SignupForm extends Frontend
{
    use ConfiguresStorefrontEditor;

    private const FIELDS = ['name', 'url_key', 'short_description', 'image', 'facebook_link', 'twitter_link'];

    public function getUrlSuffix()
    {
        return $this->helperData->getUrlSuffix();
    }

    public function getAuthor()
    {
        $author = $this->coreRegistry->registry('smcstylus_author');

        if (!$author) {
            return array_fill_keys(self::FIELDS, '');
        }

        $values = [];
        foreach (self::FIELDS as $field) {
            $values[$field] = $author->getData($field);
        }

        return $values + ['status' => $this->authorStatusType->toArray()[$author->getStatus()] ?? ''];
    }
}
