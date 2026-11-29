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
 * Mirrors a left-to-right stylesheet for right-to-left pages, in the spirit of RTLCSS:
 * physical sides (left/right) are swapped in property names and keyword values, four-value
 * shorthands and radii are reordered, horizontal translations and shadow offsets are negated.
 * Selectors, custom properties, url() and string contents are never touched.
 */
class CssFlipper
{
    private const FOUR_VALUE_PROPERTIES = [
        'margin', 'padding', 'inset', 'border-width', 'border-style', 'border-color',
        'scroll-margin', 'scroll-padding',
    ];

    private const KEYWORD_PROPERTIES = [
        'float', 'clear', 'text-align', 'text-align-last', 'justify-content', 'justify-items',
        'justify-self', 'background', 'background-position', 'background-position-x',
        'mask-position', 'object-position', 'transform-origin', 'perspective-origin',
        'transition', 'transition-property', 'will-change',
    ];

    private const SHADOW_PROPERTIES = ['box-shadow', 'text-shadow'];

    private const TRANSFORM_PROPERTIES = ['transform'];

    private const CURSORS = [
        'e-resize' => 'w-resize', 'w-resize' => 'e-resize',
        'ne-resize' => 'nw-resize', 'nw-resize' => 'ne-resize',
        'se-resize' => 'sw-resize', 'sw-resize' => 'se-resize',
        'nesw-resize' => 'nwse-resize', 'nwse-resize' => 'nesw-resize',
    ];

    public function flip(string $css): string
    {
        $output = '';
        $buffer = '';
        $length = strlen($css);
        $depth = 0;

        for ($i = 0; $i < $length; $i++) {
            $char = $css[$i];

            if ($char === '/' && ($css[$i + 1] ?? '') === '*') {
                $end = strpos($css, '*/', $i + 2);
                $end = $end === false ? $length : $end + 2;
                $buffer .= substr($css, $i, $end - $i);
                $i = $end - 1;
                continue;
            }

            if ($char === '"' || $char === "'") {
                $end = $this->findStringEnd($css, $i);
                $buffer .= substr($css, $i, $end - $i + 1);
                $i = $end;
                continue;
            }

            if ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth = max(0, $depth - 1);
            }

            if ($depth > 0) {
                $buffer .= $char;
                continue;
            }

            if ($char === '{') {
                $output .= $buffer . $char;
                $buffer = '';
            } elseif ($char === ';' || $char === '}') {
                $output .= $this->flipSegment($buffer) . $char;
                $buffer = '';
            } else {
                $buffer .= $char;
            }
        }

        return $output . $buffer;
    }

    /**
     * A segment closed by ";" or "}" is a declaration when it holds a top-level colon,
     * at-statements (@import, @charset) are left as they are.
     */
    private function flipSegment(string $segment): string
    {
        $trimmed = ltrim($segment);
        if ($trimmed === '' || $trimmed[0] === '@') {
            return $segment;
        }

        $colon = $this->findTopLevel($segment, ':');
        if ($colon === null) {
            return $segment;
        }

        $rawProperty = substr($segment, 0, $colon);
        $rawValue = substr($segment, $colon + 1);
        $property = strtolower(trim($this->stripComments($rawProperty)));

        if ($property === '' || strpos($property, '--') === 0) {
            return $segment;
        }

        return $this->flipPropertyName($rawProperty) . ':' . $this->flipValue($property, $rawValue);
    }

    private function flipPropertyName(string $rawProperty): string
    {
        $parts = preg_split('#(/\*.*?\*/)#s', $rawProperty, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$rawProperty];

        foreach ($parts as $index => $part) {
            if (strpos($part, '/*') === 0) {
                continue;
            }
            $parts[$index] = (string) preg_replace_callback(
                '/(?<=^|[\s\-])(left|right)(?=$|[\s\-])/i',
                function (array $match): string {
                    return $this->swapSide($match[1]);
                },
                $part
            );
        }

        return implode('', $parts);
    }

    private function flipValue(string $property, string $rawValue): string
    {
        $base = (string) preg_replace('/^-(webkit|moz|ms|o)-/', '', $property);

        [$value, $important] = $this->splitImportant($rawValue);

        if (in_array($base, self::FOUR_VALUE_PROPERTIES, true)) {
            $value = $this->flipFourValues($value);
        } elseif ($base === 'border-radius') {
            $value = $this->flipRadius($value);
        } elseif (in_array($base, self::KEYWORD_PROPERTIES, true)) {
            $value = $this->swapTopLevelKeywords($value);
        } elseif (in_array($base, self::SHADOW_PROPERTIES, true)) {
            $value = $this->flipShadows($value);
        } elseif (in_array($base, self::TRANSFORM_PROPERTIES, true)) {
            $value = $this->flipTransform($value);
        } elseif ($base === 'cursor') {
            $value = $this->flipCursor($value);
        }

        return $value . $important;
    }

    private function flipFourValues(string $value): string
    {
        $parts = $this->splitTopLevelWhitespace($value);
        if (count($parts['tokens']) !== 4) {
            return $value;
        }

        [$top, $right, $bottom, $left] = $parts['tokens'];

        return $parts['lead'] . implode(' ', [$top, $left, $bottom, $right]) . $parts['trail'];
    }

    private function flipRadius(string $value): string
    {
        $groups = $this->splitTopLevel($value, '/');

        foreach ($groups as $index => $group) {
            $parts = $this->splitTopLevelWhitespace($group);
            $tokens = $parts['tokens'];

            switch (count($tokens)) {
                case 4:
                    $tokens = [$tokens[1], $tokens[0], $tokens[3], $tokens[2]];
                    break;
                case 3:
                    $tokens = [$tokens[1], $tokens[0], $tokens[1], $tokens[2]];
                    break;
                case 2:
                    $tokens = [$tokens[1], $tokens[0]];
                    break;
                default:
                    continue 2;
            }

            $groups[$index] = $parts['lead'] . implode(' ', $tokens) . $parts['trail'];
        }

        return implode('/', $groups);
    }

    private function flipShadows(string $value): string
    {
        $layers = $this->splitTopLevel($value, ',');

        foreach ($layers as $index => $layer) {
            $parts = $this->splitTopLevelWhitespace($layer);

            foreach ($parts['tokens'] as $position => $token) {
                if ($this->isLength($token)) {
                    $parts['tokens'][$position] = $this->negate($token);
                    $layers[$index] = $parts['lead'] . implode(' ', $parts['tokens']) . $parts['trail'];
                    break;
                }
            }
        }

        return implode(',', $layers);
    }

    private function flipTransform(string $value): string
    {
        return (string) preg_replace_callback(
            '/\b(translateX|translate|translate3d)\(\s*([^,\)\s]+)/i',
            function (array $match): string {
                return $match[1] . '(' . $this->negate($match[2]);
            },
            $value
        );
    }

    private function flipCursor(string $value): string
    {
        return (string) preg_replace_callback(
            '/\b(nesw|nwse|ne|nw|se|sw|e|w)-resize\b/i',
            static function (array $match): string {
                $cursor = strtolower($match[0]);
                return self::CURSORS[$cursor] ?? $match[0];
            },
            $value
        );
    }

    private function swapTopLevelKeywords(string $value): string
    {
        $result = '';
        $depth = 0;
        $chunk = '';
        $length = strlen($value);

        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];

            if ($depth === 0 && ($char === '"' || $char === "'")) {
                $end = $this->findStringEnd($value, $i);
                $result .= $this->swapWords($chunk) . substr($value, $i, $end - $i + 1);
                $chunk = '';
                $i = $end;
                continue;
            }

            if ($char === '(') {
                if ($depth === 0) {
                    $result .= $this->swapWords($chunk);
                    $chunk = '';
                }
                $depth++;
                $result .= $char;
                continue;
            }

            if ($depth > 0) {
                if ($char === ')') {
                    $depth--;
                }
                $result .= $char;
                continue;
            }

            $chunk .= $char;
        }

        return $result . $this->swapWords($chunk);
    }

    /**
     * Swaps left/right as whole words, including inside hyphenated names such as
     * margin-left in a transition list, but never part of a function name.
     */
    private function swapWords(string $text): string
    {
        return (string) preg_replace_callback(
            '/(?<![\w])((?:[a-z]+-)*)(left|right)((?:-[a-z]+)*)(?![\w\-(])/i',
            function (array $match): string {
                return $match[1] . $this->swapSide($match[2]) . $match[3];
            },
            $text
        );
    }

    private function swapSide(string $side): string
    {
        $swapped = strtolower($side) === 'left' ? 'right' : 'left';

        if ($side === strtoupper($side)) {
            return strtoupper($swapped);
        }

        return $swapped;
    }

    private function negate(string $token): string
    {
        if (!$this->isLength($token)) {
            return $token;
        }

        if (preg_match('/^[+-]?0*\.?0+(?:[a-z%]*)$/i', $token)) {
            return $token;
        }

        if ($token[0] === '-') {
            return substr($token, 1);
        }

        if ($token[0] === '+') {
            return '-' . substr($token, 1);
        }

        return '-' . $token;
    }

    private function isLength(string $token): bool
    {
        return (bool) preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([a-z%]*)$/i', $token);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitImportant(string $value): array
    {
        if (preg_match('/^(.*?)(\s*!\s*important\s*)$/is', $value, $match)) {
            return [$match[1], $match[2]];
        }

        return [$value, ''];
    }

    /**
     * @return array{lead: string, trail: string, tokens: string[]}
     */
    private function splitTopLevelWhitespace(string $value): array
    {
        preg_match('/^(\s*)(.*?)(\s*)$/s', $value, $match);

        $tokens = [];
        $current = '';
        $depth = 0;
        $body = $match[2];
        $length = strlen($body);

        for ($i = 0; $i < $length; $i++) {
            $char = $body[$i];
            if ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth = max(0, $depth - 1);
            }

            if ($depth === 0 && ctype_space($char)) {
                if ($current !== '') {
                    $tokens[] = $current;
                    $current = '';
                }
                continue;
            }

            $current .= $char;
        }

        if ($current !== '') {
            $tokens[] = $current;
        }

        return ['lead' => $match[1], 'trail' => $match[3], 'tokens' => $tokens];
    }

    /**
     * @return string[]
     */
    private function splitTopLevel(string $value, string $separator): array
    {
        $parts = [];
        $current = '';
        $depth = 0;
        $length = strlen($value);

        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];
            if ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth = max(0, $depth - 1);
            }

            if ($depth === 0 && $char === $separator) {
                $parts[] = $current;
                $current = '';
                continue;
            }

            $current .= $char;
        }

        $parts[] = $current;

        return $parts;
    }

    private function findTopLevel(string $text, string $needle): ?int
    {
        $depth = 0;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];
            if ($char === '/' && ($text[$i + 1] ?? '') === '*') {
                $end = strpos($text, '*/', $i + 2);
                if ($end === false) {
                    return null;
                }
                $i = $end + 1;
                continue;
            }
            if ($char === '"' || $char === "'") {
                $i = $this->findStringEnd($text, $i);
                continue;
            }
            if ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth = max(0, $depth - 1);
            } elseif ($depth === 0 && $char === $needle) {
                return $i;
            }
        }

        return null;
    }

    private function findStringEnd(string $text, int $start): int
    {
        $quote = $text[$start];
        $length = strlen($text);

        for ($i = $start + 1; $i < $length; $i++) {
            if ($text[$i] === '\\') {
                $i++;
                continue;
            }
            if ($text[$i] === $quote) {
                return $i;
            }
        }

        return $length - 1;
    }

    private function stripComments(string $text): string
    {
        return (string) preg_replace('#/\*.*?\*/#s', '', $text);
    }
}
