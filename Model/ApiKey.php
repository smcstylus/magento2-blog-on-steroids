<?php
/**
 * SMCstylus_Blog – Model: one REST API key.
 *
 * A key is stored as a SHA-256 digest and a short prefix, never as itself. The
 * key is shown once, when it is generated, and cannot be recovered afterwards -
 * so a copy of the database yields no usable credential.
 *
 * SHA-256 rather than a password hash on purpose: a key is 256 bits from
 * `random_bytes`, so there is nothing to guess, and a deliberately slow hash
 * would only add its cost to every request.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model;

use Magento\Framework\Model\AbstractModel;

/**
 * Class ApiKey
 * @package SMCstylus\Blog\Model
 */
class ApiKey extends AbstractModel
{
    /**
     * How many characters of a key are kept so it can be recognised later.
     */
    public const PREFIX_LENGTH = 8;

    /**
     * And how many from the end, so two keys can be told apart by sight.
     *
     * Twelve of sixty-four characters are shown in all, which leaves far more
     * randomness than anything could search through.
     */
    public const SUFFIX_LENGTH = 4;

    /**
     * How long a generated key is, in characters.
     */
    public const KEY_LENGTH = 64;

    /**
     * @return void
     */
    protected function _construct()
    {
        $this->_init(ResourceModel\ApiKey::class);
    }

    /**
     * A new key, as the caller will send it. It is not stored in this form.
     *
     * @return string
     */
    public static function generate(): string
    {
        return bin2hex(random_bytes(self::KEY_LENGTH / 2));
    }

    /**
     * The digest a key is recognised by.
     *
     * @param string $key
     *
     * @return string
     */
    public static function digest(string $key): string
    {
        return hash('sha256', $key);
    }

    /**
     * What to show in place of the key: enough to recognise it, no more.
     *
     * @return string
     */
    public function getMaskedKey(): string
    {
        $suffix = (string)$this->getKeySuffix();

        // A key stored before the tail was kept has no tail to show.
        return $this->getKeyPrefix() . str_repeat('•', 12) . $suffix;
    }

    /**
     * Whether this key may still be used.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return (bool)$this->getId() && !$this->isRevoked() && !$this->hasExpired();
    }

    /**
     * @return bool
     */
    public function isRevoked(): bool
    {
        return (bool)$this->getRevokedAt();
    }

    /**
     * Whether this key's expiry has passed. A key with no expiry never does.
     *
     * @return bool
     */
    public function hasExpired(): bool
    {
        $expires = $this->getExpiresAt();

        return $expires !== null && $expires !== '' && strtotime((string)$expires) < time();
    }

    /**
     * One word for the screen.
     *
     * @return string
     */
    public function getStatusLabel(): string
    {
        if ($this->isRevoked()) {
            return (string)__('Revoked');
        }

        if ($this->hasExpired()) {
            return (string)__('Expired');
        }

        return (string)__('Active');
    }
}
