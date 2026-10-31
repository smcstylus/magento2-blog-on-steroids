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

use Magento\Backend\Model\Auth\Session as AdminSession;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Model\Security\SignedToken;

/**
 * Marks a staff member's browser as "do not count my views" when they sign in
 * to the admin. Storefronts under the admin's own parent domain get the cookie
 * straight from the admin response (Domain=.parent); a storefront on another
 * domain gets it from a hidden signed image the admin page loads from that
 * host, because a browser keeps a host's cookies apart from every other host's.
 */
class StaffMark
{
    public const CONFIG_ENABLED = 'smcblog/display/staff_auto_exclude';
    private const SESSION_DONE = 'smcblog_staff_marked';
    private const SESSION_PENDING = 'smcblog_staff_beacon_hosts';
    private const PURPOSE = 'blog-staff-noviews';
    private const COOKIE_LIFETIME = 365 * 86400;

    /** A beacon link stops working after this many seconds. */
    public const LINK_LIFETIME = 600;

    /** @var string[] Beacon hosts handed to the page in this request (read by the CSP collector) */
    private array $rendered = [];

    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly CookieManagerInterface $cookies,
        private readonly CookieMetadataFactory $cookieMetadata,
        private readonly AdminSession $session,
        private readonly RequestInterface $request,
        private readonly SignedToken $signedToken
    ) {
    }

    public function isEnabled(): bool
    {
        return (bool)$this->config->getValue(self::CONFIG_ENABLED);
    }

    /**
     * Marks the browser once per admin session (or again when forced, at sign-in).
     */
    public function run(bool $force = false): void
    {
        if (!$this->isEnabled() || (!$force && $this->session->getData(self::SESSION_DONE))) {
            return;
        }
        $adminHost = $this->host();
        $plan = self::plan($adminHost, array_keys($this->storeBaseUrls()));
        $secure = $this->request->isSecure();
        foreach ($plan['domains'] as $domain) {
            $this->setCookie('.' . $domain, 'Lax', $secure);
        }
        if ($plan['own']) {
            $this->setCookie('', 'Lax', $secure);
        }
        $this->session->setData(self::SESSION_PENDING, $plan['beacons']);
        $this->session->setData(self::SESSION_DONE, 1);
    }

    /**
     * Signed image links for the storefront hosts the admin's own cookie cannot
     * reach; handed out once per admin session.
     *
     * @return string[]
     */
    public function takeBeacons(): array
    {
        $hosts = (array)$this->session->getData(self::SESSION_PENDING);
        if (!$hosts) {
            return [];
        }
        $this->session->setData(self::SESSION_PENDING, []);
        $bases = $this->storeBaseUrls();
        $expires = time() + self::LINK_LIFETIME;
        $links = [];
        foreach ($hosts as $host) {
            if (isset($bases[$host])) {
                $this->rendered[] = (string)$host;
                $links[] = $bases[$host] . '/smcstylus_blog/noviews/mark?e=' . $expires
                    . '&s=' . $this->signature((string)$host, $expires);
            }
        }

        return $links;
    }

    /** @return string[] */
    public function getRenderedHosts(): array
    {
        return $this->rendered;
    }

    public function signature(string $host, int $expires): string
    {
        return $this->signedToken->sign(self::PURPOSE, $host . '|' . $expires);
    }

    public function isValid(string $host, int $expires, string $signature, ?int $now = null): bool
    {
        $now = $now ?? time();

        return $host !== '' && $expires >= $now && $expires <= $now + self::LINK_LIFETIME
            && $this->signedToken->verify(self::PURPOSE, $host . '|' . $expires, $signature);
    }

    /**
     * Sets the mark cookie. A cookie set from another site's page (the beacon)
     * needs SameSite=None, which browsers only accept together with Secure.
     */
    public function setCookie(string $domain, string $sameSite, bool $secure): void
    {
        $meta = $this->cookieMetadata->createPublicCookieMetadata()
            ->setPath('/')
            ->setDuration(self::COOKIE_LIFETIME)
            ->setHttpOnly(true)
            ->setSecure($secure)
            ->setSameSite($sameSite);
        if ($domain !== '') {
            $meta->setDomain($domain);
        }
        $this->cookies->setPublicCookie(ViewCounting::COOKIE, '1', $meta);
    }

    /**
     * What to do for the admin's host and the storefront hosts.
     *
     * @param string[] $storeHosts
     * @return array{domains: string[], own: bool, beacons: string[]}
     */
    public static function plan(string $adminHost, array $storeHosts): array
    {
        $plan = ['domains' => [], 'own' => false, 'beacons' => []];
        foreach (array_unique(array_map('strtolower', $storeHosts)) as $host) {
            if ($host === $adminHost) {
                $plan['own'] = true;
            } elseif ($domain = self::sharedDomain($adminHost, $host)) {
                $plan['domains'][$domain] = $domain;
            } else {
                $plan['beacons'][] = $host;
            }
        }
        $plan['domains'] = array_values($plan['domains']);

        return $plan;
    }

    /**
     * The parent domain two hosts share ("" when none a cookie can use).
     * ponytail: no public suffix list; only the common second-level suffixes
     * (co.uk, com.au ...) are refused, any other is up to the browser.
     */
    public static function sharedDomain(string $a, string $b): string
    {
        if (filter_var($a, FILTER_VALIDATE_IP) || filter_var($b, FILTER_VALIDATE_IP)) {
            return '';
        }
        $x = array_reverse(explode('.', $a));
        $y = array_reverse(explode('.', $b));
        $common = [];
        foreach ($x as $i => $label) {
            if (!isset($y[$i]) || $y[$i] !== $label) {
                break;
            }
            $common[] = $label;
        }
        $common = array_reverse($common);
        if (count($common) < 2) {
            return '';
        }
        if (count($common) === 2 && strlen($common[1]) === 2
            && in_array($common[0], ['co', 'com', 'org', 'net', 'gov', 'ac', 'edu'], true)) {
            return '';
        }

        return implode('.', $common);
    }

    /**
     * Base URL (no trailing slash) per storefront host, https preferred.
     *
     * @return array<string,string>
     */
    private function storeBaseUrls(): array
    {
        $bases = [];
        foreach ($this->storeManager->getStores() as $store) {
            foreach ([false, true] as $secure) {
                $url = rtrim((string)$store->getBaseUrl(UrlInterface::URL_TYPE_WEB, $secure), '/');
                $host = strtolower((string)parse_url($url, PHP_URL_HOST));
                if ($host !== '' && (!isset($bases[$host]) || str_starts_with($url, 'https://'))) {
                    $bases[$host] = $url;
                }
            }
        }

        return $bases;
    }

    private function host(): string
    {
        return strtolower((string)$this->request->getHttpHost(false));
    }
}
