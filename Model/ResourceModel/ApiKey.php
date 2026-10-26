<?php
/**
 * SMCstylus_Blog – Resource: REST API keys.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Class ApiKey
 * @package SMCstylus\Blog\Model\ResourceModel
 */
class ApiKey extends AbstractDb
{
    /**
     * @return void
     */
    protected function _construct()
    {
        $this->_init('smcstylus_blog_api_key', 'key_id');
    }

    /**
     * The id of the key a caller sent, or null.
     *
     * Looked up by digest, so the key itself is never compared against
     * anything stored and never has to be read back out.
     *
     * @param string $key
     *
     * @return int|null
     */
    public function findActiveIdByKey(string $key)
    {
        if ($key === '') {
            return null;
        }

        $connection = $this->getConnection();

        $keyId = $connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), 'key_id')
                ->where('key_hash = ?', \SMCstylus\Blog\Model\ApiKey::digest($key))
                ->where('revoked_at IS NULL')
                ->where('expires_at IS NULL OR expires_at > ?', gmdate('Y-m-d H:i:s'))
                ->limit(1)
        );

        return $keyId === false || $keyId === null ? null : (int)$keyId;
    }

    /**
     * Records that a key was just used.
     *
     * Written straight to the row: this runs on every authenticated request,
     * and loading a model to change one timestamp would be two queries and a
     * save event for nothing.
     *
     * @param int $keyId
     * @param string $when
     *
     * @return void
     */
    public function stampUsed($keyId, $when)
    {
        $this->getConnection()->update(
            $this->getMainTable(),
            ['last_used_at' => $when],
            ['key_id = ?' => (int)$keyId]
        );
    }
}
