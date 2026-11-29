<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link https://matomo.org
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

declare(strict_types=1);

namespace Piwik\Plugins\RightToLeft\tests\Unit;

use PHPUnit\Framework\TestCase;
use Piwik\Plugins\RightToLeft\RtlLanguages;

/**
 * @group RightToLeft
 * @group Plugins
 */
class RtlLanguagesTest extends TestCase
{
    /**
     * @dataProvider getLanguages
     */
    public function testDetectsRightToLeftLanguages(string $code, bool $expected): void
    {
        $this->assertSame($expected, RtlLanguages::isRtl($code));
    }

    public function getLanguages(): array
    {
        return [
            'arabic' => ['ar', true],
            'persian' => ['fa', true],
            'hebrew' => ['he', true],
            'urdu' => ['ur', true],
            'dhivehi' => ['dv', true],
            'arabic region' => ['ar-EG', true],
            'arabic underscore' => ['ar_SA', true],
            'kurdish latin, as shipped by Matomo' => ['ku', false],
            'kurdish arabic script' => ['ku-Arab', true],
            'sorani' => ['ckb', true],
            'uyghur latin' => ['ug-Latn', false],
            'english' => ['en', false],
            'french' => ['fr', false],
            'brazilian portuguese' => ['pt-br', false],
            'chinese' => ['zh-cn', false],
            'tamazight' => ['tzm', false],
            'empty' => ['', false],
            'padded' => [' FA ', true],
        ];
    }

    public function testEveryRtlLanguageShippedByMatomoIsListed(): void
    {
        foreach (['ar', 'dv', 'fa', 'he', 'ur'] as $code) {
            $this->assertContains($code, RtlLanguages::getCodes());
        }
    }
}
