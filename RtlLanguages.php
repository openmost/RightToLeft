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
 * Languages written from right to left. Matomo ships Arabic, Persian, Hebrew, Urdu and Dhivehi today,
 * the other codes are covered so a translation added later works without a plugin update.
 * Kurdish (ku) is not listed: Matomo ships it in the Latin script (ku_TR), written left to right.
 */
class RtlLanguages
{
    private const CODES = [
        'ar',  // Arabic
        'arc', // Aramaic
        'ckb', // Central Kurdish (Sorani)
        'dv',  // Dhivehi
        'fa',  // Persian
        'he',  // Hebrew
        'iw',  // Hebrew, legacy code
        'ks',  // Kashmiri
        'ps',  // Pashto
        'sd',  // Sindhi
        'ug',  // Uyghur
        'ur',  // Urdu
        'yi',  // Yiddish
    ];

    /**
     * True for a Matomo language code (ar, fa, pt-br, zh-cn...) of a right-to-left language,
     * regional variants included (ar-eg, fa-af).
     */
    public static function isRtl(string $languageCode): bool
    {
        $code = strtolower(str_replace('_', '-', trim($languageCode)));
        if ($code === '') {
            return false;
        }

        if (in_array($code, self::CODES, true)) {
            return true;
        }

        // Scripts written left to right override the language default (ku-latn, az-latn...)
        if (preg_match('/-(arab|hebr|thaa|syrc|nkoo|adlm)(-|$)/', $code)) {
            return true;
        }
        if (preg_match('/-(latn|cyrl)(-|$)/', $code)) {
            return false;
        }

        return in_array(explode('-', $code)[0], self::CODES, true);
    }

    /**
     * @return string[]
     */
    public static function getCodes(): array
    {
        return self::CODES;
    }
}
