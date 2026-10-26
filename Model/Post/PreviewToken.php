<?php
/**
 * SMCstylus_Blog – proof that a preview link came from the admin.
 *
 * The History tab offers a Preview for each revision, and that link has to
 * point at the storefront: a revision is only worth looking at rendered in
 * the real theme. So the address is public, and its identifier is a
 * sequential integer.
 *
 * Which meant anyone could count upwards through `historyId` and read every
 * revision of every post on the site - drafts, text that was taken out again,
 * whatever an author wrote and thought better of. The only guard was that the
 * post the revision belongs to had to be enabled, which says nothing about
 * whether the revision was ever meant to be seen.
 *
 * A link now carries a short proof that the admin produced it. The proof is
 * an HMAC of the pair it is for, keyed with the installation's own crypt key,
 * so it cannot be computed from outside and cannot be moved to a different
 * revision. No session is involved, which matters: the admin and the
 * storefront are usually different hosts, so an admin cookie does not reach
 * the storefront to be checked.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Post;

use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\Config\ConfigOptionsListConstants;
use Magento\Framework\Exception\LocalizedException;
use SMCstylus\MainCore\Model\Security\SignedToken;

class PreviewToken
{
    private const PURPOSE = 'smcblog_post_preview';

    private ?string $key = null;

    public function __construct(
        private readonly DeploymentConfig $deploymentConfig,
        private readonly SignedToken $signedToken
    ) {
    }

    /**
     * The proof for one revision of one post, signed by MainCore.
     */
    public function for(int $postId, int $historyId): string
    {
        try {
            return $this->signedToken->sign(self::PURPOSE, $postId . ':' . $historyId);
        } catch (LocalizedException) {
            // no crypt key: an empty token, which isValid() always refuses
            return '';
        }
    }

    /**
     * Whether a token presented for this pair is the one that was issued.
     *
     * Links never expire and may already have been shared, so a token made by
     * the earlier scheme (HMAC of the pair keyed with the raw crypt key) is
     * still accepted. Both comparisons are constant-time.
     */
    public function isValid(int $postId, int $historyId, string $presented): bool
    {
        if ($presented === '') {
            return false;
        }

        return $this->signedToken->verify(self::PURPOSE, $postId . ':' . $historyId, $presented)
            || hash_equals(hash_hmac('sha256', $postId . ':' . $historyId, $this->legacyKey()), $presented);
    }

    /**
     * The crypt key the earlier tokens were keyed with.
     *
     * Without one a random per-process key makes the legacy fallback fail
     * closed (no legacy token can ever match it).
     */
    private function legacyKey(): string
    {
        if ($this->key !== null) {
            return $this->key;
        }

        $key = (string)$this->deploymentConfig->get(
            ConfigOptionsListConstants::CONFIG_PATH_CRYPT_KEY
        );

        return $this->key = $key !== '' ? $key : bin2hex(random_bytes(32));
    }
}
