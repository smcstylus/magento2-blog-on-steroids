<?php
/**
 * SMCstylus_Blog – what an imported record is carrying.
 *
 * An administrator writing a post may legitimately put JavaScript in it, and
 * nothing here takes that away: the admin editor is untouched and an export
 * of a post with a script in it imports back exactly as it left.
 *
 * What an import cannot vouch for is where the file came from. A CSV handed
 * over by someone else, or a WordPress database that was compromised before
 * it was read, can carry a payload into every page of the blog. So an import
 * reads what it is about to store and says what it found, by record and by
 * kind, and then stores it. It refuses nothing and alters nothing: the person
 * running the import is the one who knows whether a script from a particular
 * host belongs there.
 *
 * Content is no part of an SQL injection here - every query the module builds
 * binds its parameters - so what this looks for is the thing content really
 * can do: run in a reader's browser.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Import;

class ContentScan
{
    /**
     * Each pattern against one thing worth being told about. The label is what
     * the administrator reads, so it says what was found rather than naming a
     * rule.
     */
    private const PATTERNS = [
        'PHP open tag' => '/<\?(?:php|=)/i',
        '<base> tag, which rewrites every relative link on the page' => '/<base\b[^>]*\bhref/i',
        'javascript: URL' => '/(?:href|src|action)\s*=\s*["\']?\s*javascript:/i',
        'eval()' => '/\beval\s*\(/i',
        'Function() built from a string' => '/\bnew\s+Function\s*\(/i',
        'atob(), which decodes base64 at runtime' => '/\batob\s*\(/i',
        'unescape()' => '/\bunescape\s*\(/i',
        'document.write()' => '/\bdocument\s*\.\s*write\s*\(/i',
        'reads document.cookie' => '/\bdocument\s*\.\s*cookie/i',
        'a base64 blob long enough to hide a script in' => '/base64\s*,\s*[A-Za-z0-9+\/=]{200,}/',
    ];

    /** Inline handlers are worth naming individually: one is a style, twenty is a payload. */
    private const EVENT_HANDLER = '/\son(?:error|load|click|mouseover|mouseenter|focus|submit|toggle|animationstart)\s*=/i';

    /** Off-site resources: the host is what the administrator needs to recognise. */
    private const REMOTE_SCRIPT = '/<script\b[^>]*\bsrc\s*=\s*["\']?([^"\'>\s]+)/i';
    private const REMOTE_FRAME = '/<iframe\b[^>]*\bsrc\s*=\s*["\']?([^"\'>\s]+)/i';

    /** Text put out of sight. On its own it is a layout trick; around a link it is spam. */
    private const HIDDEN = '/(?:display\s*:\s*none|visibility\s*:\s*hidden|text-indent\s*:\s*-\d{3,}|left\s*:\s*-\d{3,}px|font-size\s*:\s*0)/i';

    /**
     * Everything worth mentioning about one record, as short phrases.
     *
     * Every string in the record is read, not a chosen few: a payload put in
     * a meta description runs just as well as one in the body.
     *
     * @return string[]
     */
    public function scan(array $data): array
    {
        $text = '';

        foreach ($data as $value) {
            if (is_string($value)) {
                $text .= "\n" . $value;
            }
        }

        if (trim($text) === '') {
            return [];
        }

        $found = [];

        foreach (self::PATTERNS as $label => $pattern) {
            if (preg_match($pattern, $text)) {
                $found[] = $label;
            }
        }

        if (preg_match_all(self::EVENT_HANDLER, $text, $handlers)) {
            $found[] = sprintf('%d inline event handler(s)', count($handlers[0]));
        }

        foreach ([self::REMOTE_SCRIPT => 'script', self::REMOTE_FRAME => 'iframe'] as $pattern => $what) {
            $hosts = $this->remoteHosts($pattern, $text);

            if ($hosts !== []) {
                $found[] = sprintf('%s from %s', $what, implode(', ', $hosts));
            }
        }

        if (preg_match(self::HIDDEN, $text) && preg_match('/<a\b[^>]*\bhref/i', $text)) {
            $found[] = 'a link inside hidden text';
        }

        return $found;
    }

    /**
     * One line for the import's success message.
     *
     * @param array<string, string[]> $flagged record label => what was found
     */
    public function summarise(array $flagged): string
    {
        if ($flagged === []) {
            return '';
        }

        $said = [];

        foreach (array_slice($flagged, 0, 3, true) as $label => $found) {
            $said[] = sprintf('%s (%s)', $label, implode(', ', array_slice($found, 0, 3)));
        }

        $more = count($flagged) - count($said);

        return ' ' . (string)__(
            'Imported as given. %1 record(s) carry code worth a look: %2%3',
            count($flagged),
            implode('; ', $said),
            $more > 0 ? (string)__(' and %1 more.', $more) : '.'
        );
    }

    /**
     * @return string[] the distinct off-site hosts a pattern points at
     */
    private function remoteHosts(string $pattern, string $text): array
    {
        if (!preg_match_all($pattern, $text, $matches)) {
            return [];
        }

        $hosts = [];

        foreach ($matches[1] as $url) {
            $host = parse_url(html_entity_decode($url), PHP_URL_HOST);

            // A relative or same-origin path has no host and is the blog's own.
            if (is_string($host) && $host !== '') {
                $hosts[strtolower($host)] = true;
            }
        }

        return array_slice(array_keys($hosts), 0, 5);
    }
}
