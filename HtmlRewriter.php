<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

declare(strict_types=1);

namespace Piwik\Plugins\RightToLeft;

/**
 * Turns a full Matomo page into a right-to-left page: dir="rtl" on the <html> element and the merged
 * stylesheet replaced by its mirrored copy. Done on the server so the page never paints left to right first.
 */
class HtmlRewriter
{
    public function rewrite(string $html, string $rtlStylesheetUrl): string
    {
        if (!preg_match('/<html\b([^>]*)>/i', $html, $root)) {
            return $html;
        }

        // A page that already declares its direction comes from a Matomo version with native right-to-left
        // support: its own stylesheet is already right, mirroring it again would turn it back
        if (preg_match('/\sdir\s*=/i', $root[1])) {
            return $html;
        }

        $html = (string) preg_replace('/<html\b/i', '<html dir="rtl"', $html, 1);

        // Matomo appends its cache buster to the core URL when rendering, escaped or not (&cb= / &amp;cb=)
        return (string) preg_replace(
            '/href="index\.php\?module=Proxy&(?:amp;)?action=getCss(?:&(?:amp;)?cb=[^"]*)?"/',
            'href="' . htmlspecialchars($rtlStylesheetUrl, ENT_QUOTES, 'UTF-8') . '"',
            $html
        );
    }
}
