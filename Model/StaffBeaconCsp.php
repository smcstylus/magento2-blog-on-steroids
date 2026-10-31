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

namespace SMCstylus\Blog\Model;

use Magento\Csp\Api\PolicyCollectorInterface;
use Magento\Csp\Model\Policy\FetchPolicy;

/**
 * Lets the admin page load the staff-mark images from the storefront hosts it
 * rendered them for (only when an img-src policy exists to extend).
 */
class StaffBeaconCsp implements PolicyCollectorInterface
{
    public function __construct(private readonly StaffMark $staffMark)
    {
    }

    public function collect(array $defaultPolicies = []): array
    {
        $hosts = $this->staffMark->getRenderedHosts();
        foreach ($defaultPolicies as $policy) {
            if ($hosts && $policy->getId() === 'img-src') {
                $defaultPolicies[] = new FetchPolicy('img-src', false, array_map(fn($h) => 'https://' . $h, $hosts));
                break;
            }
        }

        return $defaultPolicies;
    }
}
